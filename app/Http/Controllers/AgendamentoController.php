<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Veterinario;
use App\Services\FusoHorarioAgenda;
use App\Services\VerificadorHorarioAgendamento;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AgendamentoController extends Controller
{
    private function consultaAutorizada(Request $request)
    {
        $veterinarioId = $request->user()->getKey();

        return Agendamento::query()
            ->where('veterinario_id', $veterinarioId)
            ->whereHas(
                'pet.tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            );
    }

    public function index(Request $request)
    {
        $agendamentos = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id,foto_url,especie,raca',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->withExists([
                'prontuario as atendimento_em_andamento' => fn ($query) =>
                    $query
                        ->where('prontuarios.status', 'rascunho')
                        ->where(
                            'prontuarios.veterinario_id',
                            $request->user()->getKey()
                        )
                        ->whereColumn(
                            'prontuarios.pet_id',
                            'agendamentos.pet_id'
                        ),
            ])
            ->orderBy('data_hora')
            ->get();

        foreach ($agendamentos as $agendamento) {
            if ($agendamento->pet) {
                $pet = $agendamento->pet;

                $pet->setAttribute(
                    'foto_publica_url',
                    $pet->foto_url
                        ? \Illuminate\Support\Facades\Storage::disk('public')
                            ->url($pet->foto_url)
                        : null
                );
            }
        }

        return response()->json([
            'data' => $agendamentos,
        ]);
    }

    public function store(
        Request $request,
        VerificadorHorarioAgendamento $verificador
    ) {
        $veterinarioId = $request->user()->getKey();

        $validated = $request->validate([
            'data_hora' => ['required', 'date'],

            'veterinario_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::in([$veterinarioId]),
            ],

            'pet_id' => [
                'required',
                'integer',
                'exists:pets,id',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    'pendente',
                    'confirmado',
                    'concluído',
                    'concluido',
                    'cancelado',
                ]),
            ],

            'tipo' => [
                'nullable',
                'string',
                'max:50',
            ],

            'observacao' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $petAutorizado = Pet::query()
            ->whereKey($validated['pet_id'])
            ->whereHas(
                'tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            )
            ->exists();

        if (! $petAutorizado) {
            throw ValidationException::withMessages([
                'pet_id' =>
                    'Selecione um pet cadastrado na sua conta.',
            ]);
        }

        // Interpreta o horario informado pelo usuario.
        // Datas sem fuso utilizam America/Sao_Paulo.
        // Datas com fuso explicito preservam o instante.
        $inicio = FusoHorarioAgenda::receber(
            $validated['data_hora']
        );

        // O banco armazena os horarios em UTC.
        $dataHora = FusoHorarioAgenda::paraBanco(
            $inicio
        );

        try {
            $agendamento = DB::transaction(function () use (
                $veterinarioId,
                $validated,
                $inicio,
                $dataHora,
                $verificador
            ) {
                // Serializa operacoes do mesmo veterinario.
                $vet = Veterinario::query()
                    ->whereKey($veterinarioId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Impede a criacao de consultas no passado
                // ou no mesmo instante atual.
                // A validacao acontece depois do bloqueio,
                // considerando o momento efetivo da operacao.
                if ($inicio->lessThanOrEqualTo(now())) {
                    throw ValidationException::withMessages([
                        'data_hora' =>
                            'O agendamento deve possuir uma '
                            . 'data e um horario futuros.',
                    ]);
                }

                // Valida conflitos, bloqueios e expediente.
                $verificador->validar(
                    $vet,
                    $inicio,
                    null,
                    'veterinario_id'
                );

                return Agendamento::create([
                    'data_hora' => $dataHora,

                    'veterinario_id' =>
                        $veterinarioId,

                    'pet_id' =>
                        $validated['pet_id'],

                    'status' =>
                        $validated['status'] ?? 'pendente',

                    'tipo' =>
                        $validated['tipo'] ?? 'Consulta',

                    'observacao' =>
                        $validated['observacao'] ?? null,
                ]);
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'veterinario_id' =>
                        'Este horario ja esta reservado na sua agenda.',
                ]);
            }

            throw $exception;
        }

        return response()->json(
            $agendamento->load([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ]),
            201
        );
    }

    public function show(Request $request, string $id)
    {
        $agendamento = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->findOrFail($id);

        return response()->json($agendamento);
    }

    public function update(
        Request $request,
        string $id,
        VerificadorHorarioAgendamento $verificador
    ) {
        $validated = $request->validate([
            'data_hora' => [
                'required',
                'date',
            ],

            'motivo_remarcacao' => [
                'required',
                'string',
                'min:3',
                'max:500',
            ],
        ]);

        $veterinarioId = $request->user()->getKey();

        // Converte antes de verificar se a data
        // escolhida realmente esta no futuro.
        $inicio = FusoHorarioAgenda::receber(
            $validated['data_hora']
        );

        if ($inicio->lessThanOrEqualTo(now())) {
            throw ValidationException::withMessages([
                'data_hora' =>
                    'Escolha uma data e um horario futuros.',
            ]);
        }

        $dataNova = FusoHorarioAgenda::paraBanco(
            $inicio
        );

        try {
            $agendamento = DB::transaction(function () use (
                $request,
                $id,
                $veterinarioId,
                $inicio,
                $dataNova,
                $validated,
                $verificador
            ) {
                $vet = Veterinario::query()
                    ->whereKey($veterinarioId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $agendamento = $this->consultaAutorizada($request)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if (! in_array(
                    $agendamento->status,
                    ['pendente', 'confirmado'],
                    true
                )) {
                    throw ValidationException::withMessages([
                        'status' =>
                            'Este agendamento nao pode ser remarcado.',
                    ]);
                }

                // Um atendimento iniciado nao pode ser remarcado.
                if ($agendamento->prontuario()->exists()) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Atendimentos iniciados não podem ser reagendados.',
                        ],
                    ]);
                }

                // Confirma novamente o horario depois
                // de adquirir os bloqueios da transacao.
                // Evita aceitar uma remarcacao cujo horario
                // tenha passado durante a espera pelo lock.
                if ($inicio->lessThanOrEqualTo(now())) {
                    throw ValidationException::withMessages([
                        'data_hora' =>
                            'Escolha uma data e um horario futuros.',
                    ]);
                }

                $dataAnterior =
                    FusoHorarioAgenda::paraBanco(
                        $agendamento->data_hora
                    );

                // Compara os dois horarios em UTC.
                // Fusos diferentes podem representar
                // exatamente o mesmo instante.
                if ($dataAnterior === $dataNova) {
                    throw ValidationException::withMessages([
                        'data_hora' =>
                            'Escolha um horario diferente do atual.',
                    ]);
                }

                $verificador->validar(
                    $vet,
                    $inicio,
                    (int) $agendamento->getKey(),
                    'data_hora'
                );

                $agendamento->data_hora = $dataNova;
                $agendamento->save();

                // Preserva o historico em UTC.
                DB::table('agendamento_remarcacoes')->insert([
                    'agendamento_id' =>
                        $agendamento->id,

                    'veterinario_id' =>
                        $veterinarioId,

                    'data_hora_anterior' =>
                        $dataAnterior,

                    'data_hora_nova' =>
                        $dataNova,

                    'motivo' =>
                        $validated['motivo_remarcacao'],

                    'created_at' => now(),

                    'updated_at' => now(),
                ]);

                return $agendamento;
            });
        } catch (QueryException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                throw ValidationException::withMessages([
                    'data_hora' =>
                        'Este horario ja esta reservado.',
                ]);
            }

            throw $exception;
        }

        return response()->json(
            $agendamento->load([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
        );
    }

    public function historicoRemarcacoes(
        Request $request,
        string $id
    ) {
        $agendamento = $this->consultaAutorizada($request)
            ->findOrFail($id);

        $historico = DB::table('agendamento_remarcacoes as r')
            ->join(
                'veterinarios as v',
                'v.id',
                '=',
                'r.veterinario_id'
            )
            ->where(
                'r.agendamento_id',
                $agendamento->id
            )
            ->where(
                'r.veterinario_id',
                $request->user()->getKey()
            )
            ->select([
                'r.id',
                'r.data_hora_anterior',
                'r.data_hora_nova',
                'r.motivo',
                'r.created_at',
                'r.veterinario_id',
                'v.nome as veterinario_nome',
            ])
            ->orderByDesc('r.id')
            ->get()
            ->map(function ($registro) {
                // Retorna as datas com fuso explicito.
                $registro->data_hora_anterior =
                    FusoHorarioAgenda::paraApi(
                        FusoHorarioAgenda::lerBanco(
                            $registro->data_hora_anterior
                        )
                    );

                $registro->data_hora_nova =
                    FusoHorarioAgenda::paraApi(
                        FusoHorarioAgenda::lerBanco(
                            $registro->data_hora_nova
                        )
                    );

                $registro->created_at =
                    FusoHorarioAgenda::paraApi(
                        FusoHorarioAgenda::lerBanco(
                            $registro->created_at
                        )
                    );

                return $registro;
            });

        return response()->json([
            'data' => $historico,
        ]);
    }

    public function cancelar(
        Request $request,
        string $id
    ) {
        $validated = $request->validate([
            'motivo' => [
                'required',
                'string',
                'min:3',
                'max:500',
            ],
        ]);

        $motivo = trim($validated['motivo']);

        if (mb_strlen($motivo) < 3) {
            throw ValidationException::withMessages([
                'motivo' => [
                    'Informe um motivo válido para o cancelamento.',
                ],
            ]);
        }

        $agendamento = DB::transaction(function () use (
            $request,
            $id,
            $motivo
        ) {
            // Serializa o cancelamento com as demais
            // operacoes da agenda e dos prontuarios.
            Veterinario::query()
                ->whereKey($request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $agendamento = $this
                ->consultaAutorizada($request)
                ->lockForUpdate()
                ->findOrFail($id);

            // Somente consultas abertas podem ser canceladas.
            if (! in_array(
                $agendamento->status,
                ['pendente', 'confirmado'],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' => [
                        'Este agendamento não pode ser cancelado.',
                    ],
                ]);
            }

            // Preserva prontuarios iniciados ou finalizados.
            $possuiProntuario = \App\Models\Prontuario::query()
                ->where(
                    'agendamento_id',
                    $agendamento->getKey()
                )
                ->exists();

            if ($possuiProntuario) {
                throw ValidationException::withMessages([
                    'agendamento_id' => [
                        'Este atendimento já possui um prontuário e não pode ser cancelado.',
                    ],
                ]);
            }

            // Nao exclui o registro.
            // A coluna gerada libera o horario automaticamente.
            $agendamento->status = 'cancelado';

            $agendamento->motivo_cancelamento = $motivo;

            $agendamento->cancelado_em =
                now('UTC')->format('Y-m-d H:i:s');

            $agendamento->save();

            return $agendamento;
        }, 3);

        return response()->json([
            'message' => 'Agendamento cancelado com sucesso.',
            'data' => [
                'id' => $agendamento->id,
                'status' => $agendamento->status,
                'motivo_cancelamento' =>
                    $agendamento->motivo_cancelamento,
            ],
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $this->consultaAutorizada($request)
            ->findOrFail($id);

        return response()->json([
            'message' =>
                'A exclusao de agendamentos ainda nao esta disponivel.',
        ], 405);
    }
}

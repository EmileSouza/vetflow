<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Pet;
use Carbon\Carbon;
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
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->orderBy('data_hora')
            ->get();

        return response()->json([
            'data' => $agendamentos,
        ]);
    }

    public function store(Request $request)
    {
        $veterinarioId = $request->user()->getKey();

        $validated = $request->validate([
            'data_hora' => [
                'required',
                'date',
            ],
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
                Rule::in([
                    'Consulta',
                    'Retorno',
                    'Vacinação',
                    'Exame',
                ]),
            ],
            'observacao' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        // Confirma que o pet pertence ao profissional.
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
                'pet_id' => [
                    'Selecione um pet cadastrado na sua conta.',
                ],
            ]);
        }

        $dataHora = Carbon::parse(
            $validated['data_hora']
        )->format('Y-m-d H:i:s');

        $conflito = Agendamento::query()
            ->where('veterinario_id', $veterinarioId)
            ->where('data_hora', $dataHora)
            ->exists();

        if ($conflito) {
            throw ValidationException::withMessages([
                'veterinario_id' => [
                    'Você já possui um agendamento neste horário.',
                ],
            ]);
        }

        try {
            $agendamento = Agendamento::create([
                'data_hora' => $dataHora,
                'veterinario_id' => $veterinarioId,
                'pet_id' => $validated['pet_id'],
                'status' => $validated['status'] ?? 'pendente',
                'tipo' => $validated['tipo'] ?? 'Consulta',
                'observacao' => $validated['observacao'] ?? null,
            ]);
        } catch (QueryException $exception) {
            $codigo = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($codigo === 1062) {
                throw ValidationException::withMessages([
                    'veterinario_id' => [
                        'Este horário já está reservado na sua agenda.',
                    ],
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

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'data_hora' => [
                'required',
                'date',
                'after:now',
            ],
            'motivo_remarcacao' => [
                'required',
                'string',
                'min:3',
                'max:500',
            ],
        ]);

        $veterinarioId = $request->user()->getKey();

        $dataNova = Carbon::parse(
            $validated['data_hora']
        )->format('Y-m-d H:i:s');

        try {
            $agendamento = DB::transaction(function () use (
                $request,
                $id,
                $veterinarioId,
                $dataNova,
                $validated
            ) {
                $agendamento = $this
                    ->consultaAutorizada($request)
                    ->lockForUpdate()
                    ->findOrFail($id);

                // Só permite remarcar consultas abertas.
                if (! in_array(
                    $agendamento->status,
                    ['pendente', 'confirmado'],
                    true
                )) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Este agendamento não pode ser remarcado.',
                        ],
                    ]);
                }

                $dataAnterior = $agendamento
                    ->data_hora
                    ->format('Y-m-d H:i:s');

                if ($dataAnterior === $dataNova) {
                    throw ValidationException::withMessages([
                        'data_hora' => [
                            'Escolha um horário diferente do atual.',
                        ],
                    ]);
                }

                // Confere conflito de horário.
                $conflito = Agendamento::query()
                    ->where('veterinario_id', $veterinarioId)
                    ->where('data_hora', $dataNova)
                    ->where('id', '!=', $agendamento->id)
                    ->exists();

                if ($conflito) {
                    throw ValidationException::withMessages([
                        'data_hora' => [
                            'Você já possui um agendamento neste horário.',
                        ],
                    ]);
                }

                // Atualiza o agendamento.
                $agendamento->data_hora = $dataNova;
                $agendamento->save();

                // Registra o histórico na mesma transação.
                DB::table('agendamento_remarcacoes')->insert([
                    'agendamento_id' => $agendamento->id,
                    'veterinario_id' => $veterinarioId,
                    'data_hora_anterior' => $dataAnterior,
                    'data_hora_nova' => $dataNova,
                    'motivo' => $validated['motivo_remarcacao'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                return $agendamento;
            });
        } catch (QueryException $exception) {
            $codigo = (int) (
                $exception->errorInfo[1] ?? 0
            );

            if ($codigo === 1062) {
                throw ValidationException::withMessages([
                    'data_hora' => [
                        'Este horário já está reservado.',
                    ],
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

    // NOVO: consultar o histórico de remarcações.
    public function historicoRemarcacoes(
        Request $request,
        string $id
    ) {
        // Primeiro verifica se a consulta pertence
        // ao veterinário autenticado.
        $agendamento = $this->consultaAutorizada($request)
            ->findOrFail($id);

        // Busca somente o histórico autorizado.
        $historico = DB::table('agendamento_remarcacoes as r')
            ->join(
                'veterinarios as v',
                'v.id',
                '=',
                'r.veterinario_id'
            )
            ->where('r.agendamento_id', $agendamento->id)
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
            ->get();

        return response()->json([
            'data' => $historico,
        ]);
    }

    public function destroy(Request $request, string $id)
    {
        $this->consultaAutorizada($request)
            ->findOrFail($id);

        return response()->json([
            'message' =>
                'A exclusão de agendamentos ainda não está disponível.',
        ], 405);
    }
}

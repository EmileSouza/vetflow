<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Prontuario;
use App\Models\Veterinario;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ProntuarioController extends Controller
{
    /**
     * Somente prontuarios pertencentes ao veterinario
     * autenticado e aos seus tutores.
     */
    private function consultaAutorizada(Request $request)
    {
        $veterinarioId = $request->user()->getKey();

        return Prontuario::query()
            ->where('veterinario_id', $veterinarioId)
            ->whereHas(
                'pet.tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            );
    }

    /**
     * Somente agendamentos do profissional autenticado.
     */
    private function agendamentosAutorizados(Request $request)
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

    /**
     * Garante que o pet pertence ao profissional.
     */
    private function verificarPetAutorizado(
        Request $request,
        int $petId
    ): void {
        $veterinarioId = $request->user()->getKey();

        $autorizado = Pet::query()
            ->whereKey($petId)
            ->whereHas(
                'tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            )
            ->exists();

        if (! $autorizado) {
            throw ValidationException::withMessages([
                'pet_id' => [
                    'Selecione um pet cadastrado na sua conta.',
                ],
            ]);
        }
    }

    /**
     * Valida os campos clinicos.
     */
    private function validarDadosClinicos(
        Request $request,
        bool $permitirVinculo = false
    ): array {
        $regras = [
            'pet_id' => [
                'required',
                'integer',
                'exists:pets,id',
            ],
            'motivo' => [
                'required',
                'string',
                'max:255',
            ],
            'observacoes' => [
                'nullable',
                'string',
                'max:10000',
            ],
            'peso_kg' => [
                'nullable',
                'numeric',
                'between:0.01,999.99',
            ],
            'temperatura_c' => [
                'nullable',
                'numeric',
                'between:20,50',
            ],
            'prescricao' => [
                'nullable',
                'string',
                'max:10000',
            ],
        ];

        if ($permitirVinculo) {
            $regras['agendamento_id'] = [
                'nullable',
                'integer',
                'exists:agendamentos,id',
            ];
        }

        return $request->validate($regras);
    }

    /**
     * Carrega pet e tutor no retorno da API.
     */
    private function apresentarFoto(
        Prontuario $prontuario
    ): Prontuario {
        if ($prontuario->pet) {
            $prontuario->pet->setAttribute(
                'foto_publica_url',
                $prontuario->pet->foto_url
                    ? Storage::disk('public')->url(
                        $prontuario->pet->foto_url
                    )
                    : null
            );
        }

        return $prontuario;
    }

    private function carregarDados(Prontuario $prontuario)
    {
        $prontuario->load([
            'pet:id,nome,tutor_id,especie,raca,foto_url',
            'pet.tutor:id,nome,veterinario_id',
        ]);

        return $this->apresentarFoto($prontuario);
    }

    /**
     * Lista os prontuarios do profissional.
     */
    public function index(Request $request)
    {
        $registros = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id,especie,raca,foto_url',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->orderByDesc('data_consulta')
            ->orderByDesc('id')
            ->get()
            ->map(
                fn (Prontuario $registro) =>
                    $this->apresentarFoto($registro)
            );

        return response()->json([
            'data' => $registros,
        ]);
    }

    /**
     * Cadastro antigo: consulta sem agendamento.
     * Preservado para nao quebrar o sistema existente.
     */
    public function store(Request $request)
    {
        $validated = $this->validarDadosClinicos($request);

        $this->verificarPetAutorizado(
            $request,
            (int) $validated['pet_id']
        );

        $prontuario = new Prontuario($validated);

        // Dados controlados pelo backend.
        $prontuario->veterinario_id =
            $request->user()->getKey();

        $prontuario->data_consulta = now();
        $prontuario->status = 'finalizado';

        $prontuario->save();

        return response()->json(
            $this->carregarDados($prontuario),
            201
        );
    }

    /**
     * Consulta um prontuario do profissional.
     */
    public function show(Request $request, string $id)
    {
        $prontuario = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id,especie,raca,foto_url',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->findOrFail($id);

        return response()->json(
            $this->apresentarFoto($prontuario)
        );
    }

    /**
     * NOVO: consultar o prontuario de um agendamento.
     * Retorna data null quando ainda nao existe.
     */
    public function porAgendamento(
        Request $request,
        string $id
    ) {
        $agendamento = $this->agendamentosAutorizados($request)
            ->findOrFail($id);

        $prontuario = $this->consultaAutorizada($request)
            ->where('agendamento_id', $agendamento->id)
            ->with([
                'pet:id,nome,tutor_id,especie,raca,foto_url',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->first();

        return response()->json([
            'data' => $prontuario
                ? $this->apresentarFoto($prontuario)
                : null,
        ]);
    }

    /**
     * NOVO: iniciar atendimento criando um rascunho.
     * Pode ser vinculado ou sem agendamento.
     */
    public function criarRascunho(Request $request)
    {
        $validated = $this->validarDadosClinicos(
            $request,
            true
        );

        $this->verificarPetAutorizado(
            $request,
            (int) $validated['pet_id']
        );

        $agendamentoId = $validated['agendamento_id'] ?? null;

        try {
            $prontuario = DB::transaction(function () use (
                $request,
                $validated,
                $agendamentoId
            ) {
                // Usa o mesmo bloqueio das operacoes da Agenda.
                Veterinario::query()
                    ->whereKey($request->user()->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($agendamentoId !== null) {
                    $agendamento = $this
                        ->agendamentosAutorizados($request)
                        ->lockForUpdate()
                        ->findOrFail($agendamentoId);

                    // O pet do prontuario precisa ser exatamente
                    // o mesmo pet do agendamento.
                    if (
                        (int) $agendamento->pet_id !==
                        (int) $validated['pet_id']
                    ) {
                        throw ValidationException::withMessages([
                            'agendamento_id' => [
                                'O agendamento não pertence ao pet informado.',
                            ],
                        ]);
                    }

                    // Nao iniciar atendimento de consulta encerrada.
                    if (! in_array(
                        $agendamento->status,
                        ['pendente', 'confirmado'],
                        true
                    )) {
                        throw ValidationException::withMessages([
                            'agendamento_id' => [
                                'Não é possível iniciar um atendimento para esta consulta.',
                            ],
                        ]);
                    }
                }

                $prontuario = new Prontuario($validated);

                $prontuario->veterinario_id =
                    $request->user()->getKey();

                // A data clinica e registrada ao iniciar.
                // Ela nao usa automaticamente a data agendada.
                $prontuario->data_consulta = now();
                $prontuario->status = 'rascunho';

                $prontuario->save();

                return $prontuario;
            });
        } catch (QueryException $exception) {
            $codigo = (int) (
                $exception->errorInfo[1] ?? 0
            );

            // Impede dois prontuarios no mesmo agendamento.
            if ($codigo === 1062) {
                throw ValidationException::withMessages([
                    'agendamento_id' => [
                        'Este agendamento já possui um prontuário.',
                    ],
                ]);
            }

            throw $exception;
        }

        return response()->json(
            $this->carregarDados($prontuario),
            201
        );
    }

    /**
     * NOVO: salvar alteracoes do rascunho.
     * Nao altera o status da Agenda.
     */
    public function atualizarRascunho(
        Request $request,
        string $id
    ) {
        $validated = $request->validate([
            'motivo' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'observacoes' => [
                'sometimes',
                'nullable',
                'string',
                'max:10000',
            ],
            'peso_kg' => [
                'sometimes',
                'nullable',
                'numeric',
                'between:0.01,999.99',
            ],
            'temperatura_c' => [
                'sometimes',
                'nullable',
                'numeric',
                'between:20,50',
            ],
            'prescricao' => [
                'sometimes',
                'nullable',
                'string',
                'max:10000',
            ],
        ]);

        $prontuario = DB::transaction(function () use (
            $request,
            $id,
            $validated
        ) {
            $prontuario = $this
                ->consultaAutorizada($request)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($prontuario->status !== 'rascunho') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Somente rascunhos podem ser editados.',
                    ],
                ]);
            }

            $prontuario->fill($validated);
            $prontuario->save();

            return $prontuario;
        });

        return response()->json(
            $this->carregarDados($prontuario)
        );
    }

    /**
     * NOVO: finalizar atendimento.
     * Atualiza Prontuario e Agenda na mesma transacao.
     */
    public function finalizar(
        Request $request,
        string $id
    ) {
        $prontuario = DB::transaction(function () use (
            $request,
            $id
        ) {
            // Serializa a finalizacao com as operacoes da Agenda.
            Veterinario::query()
                ->whereKey($request->user()->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $prontuario = $this
                ->consultaAutorizada($request)
                ->lockForUpdate()
                ->findOrFail($id);

            if ($prontuario->status !== 'rascunho') {
                throw ValidationException::withMessages([
                    'status' => [
                        'Este atendimento já foi finalizado.',
                    ],
                ]);
            }

            if ($prontuario->agendamento_id !== null) {
                $agendamento = $this
                    ->agendamentosAutorizados($request)
                    ->lockForUpdate()
                    ->findOrFail(
                        $prontuario->agendamento_id
                    );

                if (
                    (int) $agendamento->pet_id !==
                    (int) $prontuario->pet_id
                ) {
                    throw ValidationException::withMessages([
                        'agendamento_id' => [
                            'O prontuário não corresponde ao pet agendado.',
                        ],
                    ]);
                }

                if (! in_array(
                    $agendamento->status,
                    ['pendente', 'confirmado'],
                    true
                )) {
                    throw ValidationException::withMessages([
                        'status' => [
                            'Esta consulta não pode ser concluída.',
                        ],
                    ]);
                }

                $agendamento->status = 'concluido';
                $agendamento->save();
            }

            $prontuario->status = 'finalizado';
            $prontuario->save();

            return $prontuario;
        });

        return response()->json(
            $this->carregarDados($prontuario)
        );
    }
}

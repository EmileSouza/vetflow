<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Models\Pet;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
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

        // Verifica a propriedade real do pet.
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
                'observacao' =>
                    $validated['observacao'] ?? null,
            ]);
        } catch (QueryException $exception) {
            $codigo = (int) (
                $exception->errorInfo[1] ?? 0
            );

            // MySQL 1062: chave duplicada.
            // O índice único permanece como proteção.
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
        $this->consultaAutorizada($request)
            ->findOrFail($id);

        return response()->json([
            'message' =>
                'A edição de agendamentos ainda não está disponível.',
        ], 405);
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

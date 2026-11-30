<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\Prontuario;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ProntuarioController extends Controller
{
    /**
     * Histórico clínico permitido somente
     * ao veterinário responsável pelo cadastro.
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

    public function index(Request $request)
    {
        $registros = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->orderByDesc('data_consulta')
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'data' => $registros,
        ]);
    }

    public function store(Request $request)
    {
        $veterinarioId = $request->user()->getKey();

        $validated = $request->validate([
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
        ]);

        // A posse do pet precisa ser conferida
        // no backend, independentemente da tela.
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

        $prontuario = new Prontuario($validated);

        // Esses dados não vêm do navegador.
        $prontuario->veterinario_id = $veterinarioId;
        $prontuario->data_consulta = now();

        $prontuario->save();

        return response()->json(
            $prontuario->load([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ]),
            201
        );
    }

    public function show(Request $request, string $id)
    {
        $prontuario = $this->consultaAutorizada($request)
            ->with([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->findOrFail($id);

        return response()->json($prontuario);
    }
}

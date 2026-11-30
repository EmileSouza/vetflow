<?php

namespace App\Http\Controllers;

use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TutorController extends Controller
{
    public function index(Request $request)
    {
        $tutores = Tutor::query()
            ->where(
                'veterinario_id',
                $request->user()->getKey()
            )
            ->orderBy('nome')
            ->get();

        return response()->json([
            'data' => $tutores,
        ]);
    }

    public function store(Request $request)
    {
        $veterinarioId = $request->user()->getKey();

        $validated = $request->validate([
            'nome' => [
                'required',
                'string',
                'max:255',
            ],
            'cpf' => [
                'required',
                'string',
                'max:14',
                Rule::unique('tutores', 'cpf')
                    ->where('veterinario_id', $veterinarioId),
            ],
            'telefone' => [
                'required',
                'string',
                'max:20',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tutores', 'email')
                    ->where('veterinario_id', $veterinarioId),
            ],
            'endereco' => [
                'nullable',
                'string',
            ],
        ]);

        $tutor = new Tutor($validated);

        // Nunca aceitar veterinario_id enviado
        // pelo navegador.
        $tutor->veterinario_id = $veterinarioId;

        $tutor->save();

        return response()->json($tutor, 201);
    }

    public function show(Request $request, string $id)
    {
        $tutor = $this->tutorDoVeterinario(
            $request,
            $id
        );

        return response()->json($tutor);
    }

    public function update(Request $request, string $id)
    {
        $tutor = $this->tutorDoVeterinario(
            $request,
            $id
        );

        $veterinarioId = $request->user()->getKey();

        $validated = $request->validate([
            'nome' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],
            'cpf' => [
                'sometimes',
                'required',
                'string',
                'max:14',
                Rule::unique('tutores', 'cpf')
                    ->where('veterinario_id', $veterinarioId)
                    ->ignore($tutor->id),
            ],
            'telefone' => [
                'sometimes',
                'required',
                'string',
                'max:20',
            ],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('tutores', 'email')
                    ->where('veterinario_id', $veterinarioId)
                    ->ignore($tutor->id),
            ],
            'endereco' => [
                'nullable',
                'string',
            ],
        ]);

        $tutor->update($validated);

        return response()->json($tutor->refresh());
    }

    public function destroy(Request $request, string $id)
    {
        $tutor = $this->tutorDoVeterinario(
            $request,
            $id
        );

        // Evita apagar pets e históricos associados
        // por causa da exclusão em cascata do banco.
        if ($tutor->pets()->exists()) {
            return response()->json([
                'message' =>
                    'Este tutor possui pets cadastrados e não pode ser excluído.',
            ], 409);
        }

        $tutor->delete();

        return response()->noContent();
    }

    private function tutorDoVeterinario(
        Request $request,
        string $id
    ): Tutor {
        // Se o tutor pertence a outro veterinário
        // ou não possui proprietário atribuído,
        // retorna 404 sem revelar seus dados.
        return Tutor::query()
            ->where(
                'veterinario_id',
                $request->user()->getKey()
            )
            ->findOrFail($id);
    }
}

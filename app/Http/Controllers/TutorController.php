<?php

namespace App\Http\Controllers;

use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            ->with([
                'pets' => fn ($query) => $query
                    ->select([
                        'id',
                        'nome',
                        'especie',
                        'tutor_id',
                        'foto_url',
                    ])
                    ->orderBy('nome')
                    ->orderBy('id'),
            ])
            ->orderBy('nome')
            ->get()
            ->map(
                fn (Tutor $tutor) =>
                    $this->formatarTutorComPets($tutor)
            );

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

        // O proprietario e definido exclusivamente
        // pelo usuario autenticado.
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

        $tutor->load([
            'pets' => fn ($query) => $query
                ->select([
                    'id',
                    'nome',
                    'especie',
                    'tutor_id',
                    'foto_url',
                ])
                ->orderBy('nome')
                ->orderBy('id'),
        ]);

        return response()->json(
            $this->formatarTutorComPets($tutor)
        );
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

        // Preserva pets e historicos clinicos.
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
        return Tutor::query()
            ->where(
                'veterinario_id',
                $request->user()->getKey()
            )
            ->findOrFail($id);
    }

    private function formatarTutorComPets(
        Tutor $tutor
    ): array {
        $dados = $tutor->toArray();

        $dados['pets'] = $tutor->pets
            ->map(function ($pet) {
                return [
                    'id' => $pet->id,

                    'nome' => $pet->nome,

                    'especie' => $pet->especie,

                    'tutor_id' => $pet->tutor_id,

                    'foto_publica_url' =>
                        $pet->foto_url
                            ? Storage::disk('public')->url(
                                $pet->foto_url
                            )
                            : null,
                ];
            })
            ->values()
            ->all();

        $dados['pets_count'] = count($dados['pets']);

        return $dados;
    }
}
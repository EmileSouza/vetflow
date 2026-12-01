<?php

namespace App\Http\Controllers;

use App\Models\Pet;
use App\Models\Tutor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PetController extends Controller
{
    public function index(Request $request)
    {
        $pets = $this->consultaPetsDoVeterinario($request)
            ->with('tutor:id,nome,veterinario_id')
            ->orderBy('nome')
            ->get()
            ->map(fn (Pet $pet) => $this->formatarPet($pet));

        return response()->json([
            'data' => $pets,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validarDados($request);

        $foto = $request->file('foto');

        // O arquivo pertence ao campo foto,
        // mas o banco armazena somente seu caminho.
        unset($validated['foto']);

        $caminho = null;

        if ($foto) {
            $caminho = $foto->store('pets', 'public');

            if (! $caminho) {
                return response()->json([
                    'message' => 'Não foi possível salvar a foto.',
                ], 500);
            }
        }

        $pet = Pet::create([
            ...$validated,
            'foto_url' => $caminho,
        ]);

        return response()->json(
            $this->formatarPet(
                $pet->load('tutor:id,nome,veterinario_id')
            ),
            201
        );
    }

    public function show(Request $request, string $id)
    {
        $pet = $this->petDoVeterinario($request, $id);

        return response()->json(
            $this->formatarPet(
                $pet->load('tutor:id,nome,veterinario_id')
            )
        );
    }

    public function update(Request $request, string $id)
    {
        $pet = $this->petDoVeterinario($request, $id);

        $validated = $this->validarDados(
            $request,
            true
        );

        unset($validated['foto']);

        $fotoAntiga = $pet->foto_url;
        $fotoNova = null;

        if ($request->hasFile('foto')) {
            $fotoNova = $request->file('foto')
                ->store('pets', 'public');

            if (! $fotoNova) {
                return response()->json([
                    'message' => 'Não foi possível atualizar a foto.',
                ], 500);
            }

            $validated['foto_url'] = $fotoNova;
        }

        $pet->update($validated);

        // Só remove a foto anterior após salvar
        // a atualização do pet com sucesso.
        if ($fotoNova && $fotoAntiga) {
            Storage::disk('public')->delete($fotoAntiga);
        }

        return response()->json(
            $this->formatarPet(
                $pet->refresh()->load(
                    'tutor:id,nome,veterinario_id'
                )
            )
        );
    }

    public function destroy(Request $request, string $id)
    {
        $pet = $this->petDoVeterinario($request, $id);

        // SEGURANÇA 1:
        // Não excluir pets com agendamentos.
        if ($pet->agendamentos()->exists()) {
            return response()->json([
                'message' =>
                    'Este pet possui agendamentos e não pode ser excluído.',
            ], 409);
        }

        // SEGURANÇA 2:
        // Não excluir pets com histórico clínico.
        // Protege os prontuários do animal.
        if ($pet->prontuarios()->exists()) {
            return response()->json([
                'message' =>
                    'Este pet possui prontuários clínicos e não pode ser excluído.',
            ], 409);
        }

        // A exclusão só é permitida quando
        // não existem registros associados.
        $foto = $pet->foto_url;

        $pet->delete();

        if ($foto) {
            Storage::disk('public')->delete($foto);
        }

        return response()->noContent();
    }

    private function validarDados(
        Request $request,
        bool $atualizacao = false
    ): array {
        $veterinarioId = $request->user()->getKey();

        $obrigatorio = $atualizacao
            ? 'sometimes'
            : 'required';

        return $request->validate([
            'nome' => [
                $obrigatorio,
                'required',
                'string',
                'max:255',
            ],
            'especie' => [
                $obrigatorio,
                'required',
                'string',
                'max:255',
            ],
            'raca' => [
                'nullable',
                'string',
                'max:255',
            ],
            'data_nascimento' => [
                'nullable',
                'date',
            ],
            'tutor_id' => [
                $obrigatorio,
                'required',
                'integer',
                Rule::exists('tutores', 'id')
                    ->where('veterinario_id', $veterinarioId),
            ],
            'foto' => [
                'nullable',
                'image',
                'mimes:jpeg,png,jpg,gif',
                'max:2048',
            ],
        ]);
    }

    private function consultaPetsDoVeterinario(
        Request $request
    ) {
        $veterinarioId = $request->user()->getKey();

        return Pet::query()
            ->whereHas(
                'tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            );
    }

    private function petDoVeterinario(
        Request $request,
        string $id
    ): Pet {
        return $this->consultaPetsDoVeterinario($request)
            ->findOrFail($id);
    }

    private function formatarPet(Pet $pet): array
    {
        return [
            'id' => $pet->id,
            'nome' => $pet->nome,
            'especie' => $pet->especie,
            'raca' => $pet->raca,
            'data_nascimento' => $pet->data_nascimento,
            'tutor_id' => $pet->tutor_id,
            'tutor' => $pet->tutor,
            'foto_url' => $pet->foto_url,
            'foto_publica_url' => $pet->foto_url
                ? Storage::disk('public')->url(
                    $pet->foto_url
                )
                : null,
        ];
    }
}

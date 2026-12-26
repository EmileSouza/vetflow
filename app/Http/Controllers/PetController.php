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
    $veterinarioId = $request->user()->getKey();

    $pets = $this->consultaPetsDoVeterinario($request)
        ->with('tutor:id,nome,veterinario_id')
        ->withCount([
            'prontuarios as consultas_realizadas' => fn ($query) =>
                $query
                    ->where('veterinario_id', $veterinarioId)
                    ->where('status', 'finalizado')
        ])
        ->orderBy('nome')
        ->get()
        ->map(fn (Pet $pet) => [
            ...$this->formatarPet($pet, false),

            'consultas_realizadas' =>
                (int) $pet->consultas_realizadas,
        ]);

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
        $veterinarioId = $request->user()->getKey();

        $pet = $this->petDoVeterinario($request, $id);

        $pet->load('tutor:id,nome,veterinario_id');

        $pet->loadCount([
            'prontuarios as consultas_realizadas' => fn ($query) =>
                $query
                    ->where('veterinario_id', $veterinarioId)
                    ->where('status', 'finalizado')
        ]);

        return response()->json([
            ...$this->formatarPet($pet),

            'consultas_realizadas' =>
                (int) $pet->consultas_realizadas,
        ]);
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
            'sexo' => [
                'nullable',
                Rule::in(['macho', 'femea']),
            ],

            'castrado' => [
                'nullable',
                'boolean',
            ],

            'peso_inicial_kg' => [
                'nullable',
                'required_with:peso_inicial_data',
                'numeric',
                'between:0.01,999.99',
            ],

            'peso_inicial_data' => [
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'alergias' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'contraindicacoes' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'restricoes_clinicas' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'doencas_cronicas' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'medicamentos_em_uso' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'historico_cirurgico' => [
                'nullable',
                'string',
                'max:3000',
            ],

            'observacoes_clinicas' => [
                'nullable',
                'string',
                'max:3000',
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

    private function formatarPet(Pet $pet, bool $incluirClinico = true): array
    {
        return [
            'id' => $pet->id,
            'nome' => $pet->nome,
            'especie' => $pet->especie,
            'raca' => $pet->raca,
            'data_nascimento' => $pet->data_nascimento,
            'tutor_id' => $pet->tutor_id,
            'tutor' => $pet->tutor,
            ...($incluirClinico ? [
                'sexo' => $pet->sexo,
                'castrado' => $pet->castrado,
                'peso_inicial_kg' => $pet->peso_inicial_kg,
                'peso_inicial_data' =>
                    $pet->peso_inicial_data?->format('Y-m-d'),

                'alergias' => $pet->alergias,
                'contraindicacoes' => $pet->contraindicacoes,
                'restricoes_clinicas' => $pet->restricoes_clinicas,

                'doencas_cronicas' => $pet->doencas_cronicas,
                'medicamentos_em_uso' => $pet->medicamentos_em_uso,
                'historico_cirurgico' => $pet->historico_cirurgico,
                'observacoes_clinicas' => $pet->observacoes_clinicas,
            ] : []),

            'foto_url' => $pet->foto_url,
            'foto_publica_url' => $pet->foto_url
                ? Storage::disk('public')->url(
                    $pet->foto_url
                )
                : null,
        ];
    }
}

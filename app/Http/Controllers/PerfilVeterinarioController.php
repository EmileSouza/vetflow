<?php

namespace App\Http\Controllers;

use App\Models\Veterinario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Throwable;

class PerfilVeterinarioController extends Controller
{
    private function veterinario(Request $request): Veterinario
    {
        $usuario = $request->user();

        abort_unless(
            $usuario instanceof Veterinario,
            403
        );

        return $usuario;
    }

    private function formatarPerfil(Veterinario $vet): array
    {
        return [
            'id' => $vet->id,
            'nome' => $vet->nome,
            'email' => $vet->email,
            'telefone' => $vet->telefone,
            'especialidade' => $vet->especialidade,
            'cidade' => $vet->cidade,
            'uf' => $vet->uf,
            'crmv' => $vet->crmv,
            'crmv_uf' => $vet->crmv_uf,
            'status_crmv' => $vet->status_crmv,
            'ativo' => $vet->ativo,
            'email_verified_at' => $vet->email_verified_at,

            'foto_publica_url' => $vet->foto_url
                ? Storage::disk('public')->url($vet->foto_url)
                : null,
        ];
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $this->formatarPerfil(
                $this->veterinario($request)
            ),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $vet = $this->veterinario($request);

        $dados = $request->validate([
            'nome' => [
                'sometimes',
                'required',
                'string',
                'min:3',
                'max:255',
            ],

            'telefone' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'especialidade' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'cidade' => [
                'sometimes',
                'required',
                'string',
                'max:100',
            ],

            'uf' => [
                'sometimes',
                'required',
                Rule::in([
                    'AC', 'AL', 'AP', 'AM', 'BA',
                    'CE', 'DF', 'ES', 'GO', 'MA',
                    'MT', 'MS', 'MG', 'PA', 'PB',
                    'PR', 'PE', 'PI', 'RJ', 'RN',
                    'RS', 'RO', 'RR', 'SC', 'SP',
                    'SE', 'TO',
                ]),
            ],

            // Campos protegidos.
            'id' => ['missing'],
            'veterinario_id' => ['missing'],
            'email' => ['missing'],
            'crmv' => ['missing'],
            'crmv_uf' => ['missing'],
            'status_crmv' => ['missing'],
            'ativo' => ['missing'],
            'email_verified_at' => ['missing'],
            'password' => ['missing'],
            'foto_url' => ['missing'],
        ], [
            'nome.required' =>
                'Informe seu nome completo.',

            'nome.min' =>
                'O nome deve possuir pelo menos três caracteres.',

            'nome.max' =>
                'O nome deve possuir até 255 caracteres.',

            'telefone.max' =>
                'O telefone deve possuir até 30 caracteres.',

            'especialidade.max' =>
                'A especialidade deve possuir até 255 caracteres.',

            'cidade.max' =>
                'A cidade deve possuir até 100 caracteres.',

            'uf.in' =>
                'Selecione uma UF válida.',

            '*.missing' =>
                'Este campo não pode ser alterado pelo perfil.',
        ]);

        // Lista explícita de campos editáveis.
        $vet->fill(
            array_intersect_key(
                $dados,
                array_flip([
                    'nome',
                    'telefone',
                    'especialidade',
                    'cidade',
                    'uf',
                ])
            )
        );

        $vet->save();

        return response()->json([
            'message' => 'Perfil atualizado com sucesso.',

            'data' => $this->formatarPerfil(
                $vet->fresh()
            ),
        ]);
    }

    public function atualizarFoto(Request $request): JsonResponse
    {
        $vet = $this->veterinario($request);

        $request->validate([
            'foto' => [
                'required',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:2048',
            ],
        ], [
            'foto.required' =>
                'Selecione uma imagem.',

            'foto.image' =>
                'O arquivo selecionado não é uma imagem válida.',

            'foto.mimes' =>
                'Utilize uma imagem JPG, PNG ou WebP.',

            'foto.max' =>
                'A imagem deve possuir no máximo 2 MB.',
        ]);

        $caminho = $request->file('foto')->store(
            'veterinarios/perfil',
            'public'
        );

        if (!$caminho) {
            return response()->json([
                'message' =>
                    'Não foi possível armazenar a foto.',
            ], 500);
        }

        try {
            [$atualizado, $fotoAntiga] = DB::transaction(
                function () use ($vet, $caminho) {
                    $atualizado = Veterinario::query()
                        ->whereKey($vet->getKey())
                        ->lockForUpdate()
                        ->firstOrFail();

                    $fotoAntiga = $atualizado->foto_url;

                    $atualizado->forceFill([
                        'foto_url' => $caminho,
                    ])->save();

                    return [
                        $atualizado,
                        $fotoAntiga,
                    ];
                }
            );
        } catch (Throwable $erro) {
            $this->excluirArquivo($caminho);

            throw $erro;
        }

        // Remove a foto anterior somente após salvar a nova.
        $this->excluirArquivo($fotoAntiga);

        return response()->json([
            'message' => 'Foto atualizada com sucesso.',

            'data' => $this->formatarPerfil(
                $atualizado
            ),
        ]);
    }

    public function removerFoto(Request $request): JsonResponse
    {
        $vet = $this->veterinario($request);

        [$atualizado, $fotoAntiga] = DB::transaction(
            function () use ($vet) {
                $atualizado = Veterinario::query()
                    ->whereKey($vet->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $fotoAntiga = $atualizado->foto_url;

                $atualizado->forceFill([
                    'foto_url' => null,
                ])->save();

                return [
                    $atualizado,
                    $fotoAntiga,
                ];
            }
        );

        $this->excluirArquivo($fotoAntiga);

        return response()->json([
            'message' => 'Foto removida com sucesso.',

            'data' => $this->formatarPerfil(
                $atualizado
            ),
        ]);
    }

    private function excluirArquivo(?string $caminho): void
    {
        if (
            !$caminho ||
            !str_starts_with(
                $caminho,
                'veterinarios/perfil/'
            )
        ) {
            return;
        }

        try {
            Storage::disk('public')->delete($caminho);
        } catch (Throwable $erro) {
            report($erro);
        }
    }
}
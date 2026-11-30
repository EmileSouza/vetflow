<?php

namespace App\Http\Controllers;

use App\Models\Veterinario;
use App\Services\CodigoEmailService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class CodigoEmailController extends Controller
{
    public function enviarVerificacao(
        Request $request,
        CodigoEmailService $codigos
    ): JsonResponse {
        $veterinario = $request->user();

        if (! ($veterinario instanceof Veterinario)) {
            return response()->json([
                'message' => 'Acesso não autorizado.',
            ], 403);
        }

        $veterinario->refresh();

        if ($veterinario->email_verified_at !== null) {
            return response()->json([
                'message' => 'Este e-mail já foi confirmado.',
            ], 409);
        }

        if (! $veterinario->ativo) {
            return response()->json([
                'message' => 'Esta conta está inativa.',
            ], 403);
        }

        $enviado = $codigos->enviar(
            $veterinario,
            CodigoEmailService::VERIFICACAO
        );

        if (! $enviado) {
            return response()->json([
                'message' =>
                    'Aguarde 60 segundos antes de solicitar outro código.',
            ], 429);
        }

        return response()->json([
            'message' =>
                'Código de confirmação enviado para seu e-mail.',
        ]);
    }

    public function confirmarVerificacao(
        Request $request,
        CodigoEmailService $codigos
    ): JsonResponse {
        $dados = $request->validate([
            'codigo' => [
                'required',
                'string',
                'regex:/^\d{6}$/',
            ],
        ]);

        $veterinario = $request->user();

        if (! ($veterinario instanceof Veterinario)) {
            return response()->json([
                'message' => 'Acesso não autorizado.',
            ], 403);
        }

        $veterinario->refresh();

        if (! $veterinario->ativo) {
            return response()->json([
                'message' => 'Esta conta está inativa.',
            ], 403);
        }

        if ($veterinario->email_verified_at !== null) {
            return response()->json([
                'message' => 'Este e-mail já foi confirmado.',
            ], 409);
        }

        $confirmado = $codigos->validarEConsumir(
            $veterinario,
            CodigoEmailService::VERIFICACAO,
            $dados['codigo']
        );

        if (! $confirmado) {
            return response()->json([
                'message' =>
                    'Código inválido, expirado ou sem tentativas disponíveis.',
            ], 422);
        }

        $veterinario->forceFill([
            'email_verified_at' => now(),
        ])->save();

        return response()->json([
            'message' => 'E-mail confirmado com sucesso!',
            'email_verificado' => true,
        ]);
    }

    public function solicitarRecuperacao(
        Request $request,
        CodigoEmailService $codigos
    ): JsonResponse {
        $dados = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
        ]);

        $mensagem = [
            'message' =>
                'Se o e-mail estiver cadastrado, enviaremos um código de recuperação.',
        ];

        $veterinario = Veterinario::where(
            'email',
            $dados['email']
        )->first();

        if ($veterinario) {
            try {
                $codigos->enviar(
                    $veterinario,
                    CodigoEmailService::RECUPERACAO
                );
            } catch (Throwable $erro) {
                // Não informa publicamente se a conta existe.
                report($erro);
            }
        }

        return response()->json($mensagem);
    }

    public function redefinirSenha(
        Request $request,
        CodigoEmailService $codigos
    ): JsonResponse {
        $dados = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
            ],
            'codigo' => [
                'required',
                'string',
                'regex:/^\d{6}$/',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
            ],
        ]);

        $veterinario = Veterinario::where(
            'email',
            $dados['email']
        )->first();

        if (! $veterinario) {
            return response()->json([
                'message' => 'Código inválido ou expirado.',
            ], 422);
        }

        $resultado = DB::transaction(function () use (
            $veterinario,
            $dados,
            $codigos
        ) {
            $valido = $codigos->validarEConsumir(
                $veterinario,
                CodigoEmailService::RECUPERACAO,
                $dados['codigo']
            );

            if (! $valido) {
                return false;
            }

            $veterinario->forceFill([
                'password' => Hash::make($dados['password']),
            ])->save();

            // Desconecta todas as sessões profissionais antigas.
            $veterinario->tokens()->delete();

            return true;
        });

        if (! $resultado) {
            return response()->json([
                'message' => 'Código inválido ou expirado.',
            ], 422);
        }

        return response()->json([
            'message' =>
                'Senha redefinida com sucesso. Entre novamente.',
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Veterinario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $veterinario = Veterinario::where(
            'email',
            $request->email
        )->first();

        if (
            ! $veterinario ||
            ! Hash::check(
                $request->password,
                $veterinario->password
            )
        ) {
            return response()->json([
                'message' => 'Credenciais inválidas',
            ], 401);
        }

        $token = $veterinario
            ->createToken('vetflow-token')
            ->plainTextToken;

        return response()->json([
            'message' => 'Login realizado com sucesso!',
            'token' => $token,
            'veterinario' => $veterinario,
        ]);
    }

    public function register(Request $request)
    {
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'email' => 'required|email|unique:veterinarios,email',
            'password' => 'required|string|min:8|confirmed',
            'crmv' => 'required|string|max:50|unique:veterinarios,crmv',
            'telefone' => 'nullable|string|max:30',
            'especialidade' => 'nullable|string|max:255',
            'cidade' => 'required|string|max:100',
            'uf' => 'required|string|size:2',
        ]);

        $veterinario = Veterinario::create($validated);

        $token = $veterinario
            ->createToken('vetflow-token')
            ->plainTextToken;

        return response()->json([
            'message' => 'Cadastro realizado com sucesso!',
            'token' => $token,
            'veterinario' => $veterinario,
        ], 201);
    }

    public function me(Request $request): JsonResponse
    {
        $veterinario = $request->user();

        if (! ($veterinario instanceof Veterinario)) {
            return response()->json([
                'message' => 'Acesso exclusivo para veterinários.',
            ], 403);
        }

        // Sempre consultar os dados atuais do banco.
        $veterinario->refresh();

        return response()->json([
            'veterinario' => [
                'id' => $veterinario->id,
                'nome' => $veterinario->nome,
                'email' => $veterinario->email,
                'crmv' => $veterinario->crmv,
                'crmv_uf' => $veterinario->crmv_uf,
                'cidade' => $veterinario->cidade,
                'uf' => $veterinario->uf,

                'email_verified_at' =>
                    $veterinario->email_verified_at,

                'status_crmv' =>
                    $veterinario->status_crmv,

                'ativo' => (bool) $veterinario->ativo,

                'motivo_rejeicao_crmv' =>
                    $veterinario->status_crmv ===
                    Veterinario::CRMV_REJEITADO
                        ? $veterinario->motivo_rejeicao_crmv
                        : null,
            ],
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()
            ->currentAccessToken()
            ->delete();

        return response()->json([
            'message' => 'Deslogado com sucesso!',
        ]);
    }
}

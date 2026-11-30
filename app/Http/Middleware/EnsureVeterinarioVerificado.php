<?php

namespace App\Http\Middleware;

use App\Models\Veterinario;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureVeterinarioVerificado
{
    /**
     * Verifica se o veterinário está autorizado
     * a utilizar os recursos profissionais.
     *
     * Requisitos:
     * 1. Usuário autenticado como veterinário.
     * 2. Conta ativa.
     * 3. E-mail confirmado.
     * 4. CRMV aprovado.
     * 5. Método de verificação permitido.
     */
    public function handle(
        Request $request,
        Closure $next
    ): Response {

        // 1. Identifica o usuário autenticado.
        $veterinario = $request->user();

        // 2. Confirma que é um veterinário.
        if (! ($veterinario instanceof Veterinario)) {
            return response()->json([
                'message' => 'Acesso não autorizado.',
            ], 403);
        }

        // Consulta a situação atual no banco de dados.
        $veterinario->refresh();

        // 3. Confirma que a conta está ativa.
        if (! $veterinario->ativo) {
            return response()->json([
                'message' => 'Sua conta está inativa.',
            ], 403);
        }

        // 4. NOVO: exige confirmação de e-mail.
        if ($veterinario->email_verified_at === null) {
            return response()->json([
                'message' =>
                    'Confirme seu e-mail para acessar as funcionalidades profissionais.',
                'code' => 'EMAIL_NAO_VERIFICADO',
            ], 403);
        }

        // 5. Confirma que o CRMV está aprovado.
        if (
            $veterinario->status_crmv !==
            Veterinario::CRMV_APROVADO
        ) {
            return response()->json([
                'message' =>
                    'Seu CRMV precisa ser aprovado para acessar esta funcionalidade.',
            ], 403);
        }

        // 6. Permite CRMV aprovado manualmente.
        if (
            $veterinario->metodo_verificacao === 'manual'
        ) {
            return $next($request);
        }

        // 7. Permite CRMV simulado somente
        // em ambiente local ou de testes.
        if (
            $veterinario->metodo_verificacao === 'simulado' &&
            app()->environment('local', 'testing')
        ) {
            return $next($request);
        }

        // 8. Bloqueia qualquer outro método
        // de verificação não permitido.
        return response()->json([
            'message' =>
                'A verificação do CRMV não permite acesso profissional neste ambiente.',
        ], 403);
    }
}

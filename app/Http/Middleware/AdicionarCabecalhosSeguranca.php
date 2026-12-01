<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AdicionarCabecalhosSeguranca
{
    public function handle(
        Request $request,
        Closure $next
    ): Response {
        $response = $next($request);

        // Impede o navegador de adivinhar
        // tipos de arquivos.
        $response->headers->set(
            'X-Content-Type-Options',
            'nosniff'
        );

        // Restringe a exibicao do VetFlow
        // em iframes de outros sites.
        $response->headers->set(
            'X-Frame-Options',
            'SAMEORIGIN'
        );

        // Limita o envio de informacoes
        // da URL para outros sites.
        $response->headers->set(
            'Referrer-Policy',
            'strict-origin-when-cross-origin'
        );

        return $response;
    }
}

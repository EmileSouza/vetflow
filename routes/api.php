<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\TutorController;
use App\Http\Controllers\PetController;
use App\Http\Controllers\AgendamentoController;
use App\Http\Controllers\VeterinarioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CodigoEmailController;
use App\Http\Controllers\DashboardProfissionalController;
use App\Http\Controllers\ProntuarioController;
use App\Http\Controllers\DisponibilidadeController;
use App\Http\Controllers\BloqueioDisponibilidadeController;

use App\Http\Middleware\EnsureVeterinarioVerificado;

/*
|--------------------------------------------------------------------------
| 1. Rotas publicas
|--------------------------------------------------------------------------
*/

Route::post(
    '/login',
    [AuthController::class, 'login']
)->middleware('throttle:5,1');

Route::post(
    '/register',
    [AuthController::class, 'register']
)->middleware('throttle:3,1');

Route::get(
    '/veterinarios/buscar',
    [VeterinarioController::class, 'index']
);

/*
|--------------------------------------------------------------------------
| 2. Recuperacao de senha
|--------------------------------------------------------------------------
*/

Route::post(
    '/senha/recuperacao/solicitar',
    [CodigoEmailController::class, 'solicitarRecuperacao']
)->middleware('throttle:15,1');

Route::post(
    '/senha/recuperacao/redefinir',
    [CodigoEmailController::class, 'redefinirSenha']
)->middleware('throttle:15,1');

/*
|--------------------------------------------------------------------------
| 3. Autenticacao profissional
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    Route::get(
        '/me',
        [AuthController::class, 'me']
    );

    Route::post(
        '/logout',
        [AuthController::class, 'logout']
    );

    /*
    |--------------------------------------------------------------------------
    | 4. Confirmacao de e-mail
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/email/verificacao/enviar',
        [CodigoEmailController::class, 'enviarVerificacao']
    )->middleware('throttle:15,1');

    Route::post(
        '/email/verificacao/confirmar',
        [CodigoEmailController::class, 'confirmarVerificacao']
    )->middleware('throttle:15,1');

    /*
    |--------------------------------------------------------------------------
    | 5. Recursos profissionais protegidos
    |--------------------------------------------------------------------------
    */

    Route::middleware(
        EnsureVeterinarioVerificado::class
    )->group(function () {

        Route::get(
            '/dashboard-profissional',
            [DashboardProfissionalController::class, 'index']
        );

        // MISSAO 08H - Perfil profissional

        Route::get(
            '/meu-perfil',
            [\App\Http\Controllers\PerfilVeterinarioController::class, 'show']
        );

        Route::patch(
            '/meu-perfil',
            [\App\Http\Controllers\PerfilVeterinarioController::class, 'update']
        );

        Route::post(
            '/meu-perfil/foto',
            [\App\Http\Controllers\PerfilVeterinarioController::class, 'atualizarFoto']
        );

        Route::delete(
            '/meu-perfil/foto',
            [\App\Http\Controllers\PerfilVeterinarioController::class, 'removerFoto']
        );


        /*
        |--------------------------------------------------------------------------
        | MISSAO 07 - Disponibilidade dos Veterinarios
        |--------------------------------------------------------------------------
        */

        // Consultar horarios semanais.
        Route::get(
            '/disponibilidade',
            [DisponibilidadeController::class, 'index']
        );

        // Salvar horarios semanais.
        Route::put(
            '/disponibilidade/horarios',
            [DisponibilidadeController::class, 'atualizarHorarios']
        );

        // Consultar bloqueios, ferias e folgas.
        Route::get(
            '/disponibilidade/bloqueios',
            [BloqueioDisponibilidadeController::class, 'index']
        );

        // Criar um bloqueio.
        Route::post(
            '/disponibilidade/bloqueios',
            [BloqueioDisponibilidadeController::class, 'store']
        );

        // Excluir um bloqueio do proprio profissional.
        Route::delete(
            '/disponibilidade/bloqueios/{id}',
            [BloqueioDisponibilidadeController::class, 'destroy']
        );

        /*
        |--------------------------------------------------------------------------
        | Veterinarios
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/veterinarios',
            [VeterinarioController::class, 'index']
        )->name('veterinarios.index');

        /*
        |--------------------------------------------------------------------------
        | Tutores
        |--------------------------------------------------------------------------
        */

        Route::apiResource(
            'tutores',
            TutorController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Pets
        |--------------------------------------------------------------------------
        */

        Route::apiResource(
            'pets',
            PetController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Agendamentos
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/agendamentos/{id}/remarcacoes',
            [AgendamentoController::class, 'historicoRemarcacoes']
        );

        Route::get(
            '/agendamentos/{id}/prontuario',
            [ProntuarioController::class, 'porAgendamento']
        );

        Route::post(
            '/agendamentos/{id}/cancelar',
            [AgendamentoController::class, 'cancelar']
        )->name('agendamentos.cancelar');

        Route::apiResource(
            'agendamentos',
            AgendamentoController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Prontuarios
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/prontuarios',
            [ProntuarioController::class, 'index']
        );

        Route::post(
            '/prontuarios',
            [ProntuarioController::class, 'store']
        );

        Route::post(
            '/prontuarios/rascunhos',
            [ProntuarioController::class, 'criarRascunho']
        );

        Route::patch(
            '/prontuarios/{id}/rascunho',
            [ProntuarioController::class, 'atualizarRascunho']
        );

        Route::post(
            '/prontuarios/{id}/finalizar',
            [ProntuarioController::class, 'finalizar']
        );

        Route::get(
            '/prontuarios/{id}',
            [ProntuarioController::class, 'show']
        );

    });
});

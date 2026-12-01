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

use App\Http\Middleware\EnsureVeterinarioVerificado;

/*
|--------------------------------------------------------------------------
| 1. Rotas públicas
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
| 2. Recuperação de senha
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
| 3. Autenticação profissional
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
    | 4. Confirmação de e-mail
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

        Route::get(
         '/veterinarios',
         [VeterinarioController::class, 'index']
        )->name('veterinarios.index');


        Route::apiResource(
            'tutores',
            TutorController::class
        );

        Route::apiResource(
            'pets',
            PetController::class
        );

        Route::apiResource(
            'agendamentos',
            AgendamentoController::class
        );

        // Histórico clínico do profissional.
        Route::get(
            '/prontuarios',
            [ProntuarioController::class, 'index']
        );

        Route::post(
            '/prontuarios',
            [ProntuarioController::class, 'store']
        );

        Route::get(
            '/prontuarios/{id}',
            [ProntuarioController::class, 'show']
        );
    });
});

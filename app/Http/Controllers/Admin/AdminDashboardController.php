<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Veterinario;
use App\Services\FusoHorarioAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class AdminDashboardController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | 1. Indicadores gerais do Dashboard
    |--------------------------------------------------------------------------
    */

    public function resumo(): JsonResponse
    {
        return response()->json([
            'data' => [
                'veterinarios_total' => DB::table(
                    'veterinarios'
                )->count(),

                'crmv_pendentes' => Veterinario::where(
                    'status_crmv',
                    Veterinario::CRMV_PENDENTE
                )->count(),

                'crmv_aprovados' => Veterinario::where(
                    'status_crmv',
                    Veterinario::CRMV_APROVADO
                )->count(),

                'crmv_rejeitados' => Veterinario::where(
                    'status_crmv',
                    Veterinario::CRMV_REJEITADO
                )->count(),

                'tutores_total' => DB::table(
                    'tutores'
                )->count(),

                'pets_total' => DB::table(
                    'pets'
                )->count(),

                'agendamentos_total' => DB::table(
                    'agendamentos'
                )->count(),
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Agendamentos por periodo
    |--------------------------------------------------------------------------
    |
    | Consulta os ultimos 28 dias, incluindo hoje,
    | considerando o fuso horario local do VetFlow.
    |
    | Cada coluna representa sete dias.
    | As consultas ao banco utilizam UTC.
    |
    */

    public function agendamentosPorPeriodo(): JsonResponse
    {
        // Identifica o dia atual no horario brasileiro.
        $hoje = FusoHorarioAgenda::paraLocal(
            now()
        )->startOfDay();

        $semanas = [];

        $totalPeriodo = 0;

        // Cria quatro grupos de sete dias.
        for ($indice = 0; $indice < 4; $indice++) {

            // A primeira semana comeca 27 dias atras.
            // A quarta semana termina hoje.
            $inicioLocal = $hoje->copy()->subDays(
                27 - ($indice * 7)
            );

            // Ultimo dia exibido no grafico.
            $fimLocal = $inicioLocal
                ->copy()
                ->addDays(6);

            // Limite exclusivo do periodo.
            // Representa o inicio do dia seguinte.
            $fimExclusivoLocal = $inicioLocal
                ->copy()
                ->addDays(7);

            // Converte os limites locais para UTC.
            $inicioBanco = FusoHorarioAgenda::paraBanco(
                $inicioLocal
            );

            $fimBanco = FusoHorarioAgenda::paraBanco(
                $fimExclusivoLocal
            );

            // Conta os agendamentos pertencentes
            // exclusivamente ao periodo atual.
            $quantidade = DB::table('agendamentos')
                ->where(
                    'data_hora',
                    '>=',
                    $inicioBanco
                )
                ->where(
                    'data_hora',
                    '<',
                    $fimBanco
                )
                ->count();

            // Os rotulos e as datas exibidas
            // permanecem no horario local.
            $semanas[] = [
                'rotulo' => 'Sem ' . ($indice + 1),

                'inicio' => $inicioLocal->toDateString(),

                'fim' => $fimLocal->toDateString(),

                'quantidade' => $quantidade,
            ];

            $totalPeriodo += $quantidade;
        }

        return response()->json([
            'data' => [
                'periodo' => 'Últimos 28 dias',

                'total_periodo' => $totalPeriodo,

                'semanas' => $semanas,
            ],
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Services\FusoHorarioAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardProfissionalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $veterinarioId = $request->user()->getKey();

        // A consulta base exige duas condicoes:
        // 1. O agendamento pertence ao veterinario.
        // 2. O tutor do pet tambem pertence a ele.
        $agendamentos = Agendamento::query()
            ->where('veterinario_id', $veterinarioId)
            ->whereHas(
                'pet.tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            );

        // Total de pets distintos com agendamentos.
        $petsComAgendamentos = (clone $agendamentos)
            ->distinct()
            ->count('pet_id');

        // Total de agendamentos do profissional.
        $agendamentosTotal = (clone $agendamentos)
            ->count();

        // Usa a mesma referencia de tempo em todo
        // o processamento do Dashboard.
        $agora = now();

        // Calcula os limites do dia brasileiro
        // e converte ambos para UTC.
        [$inicioHoje, $fimHoje] =
            FusoHorarioAgenda::limitesDia($agora);

        // Conta agendamentos concluidos cuja data
        // pertence ao dia local do veterinario.
        $atendimentosHoje = (clone $agendamentos)
            ->where('data_hora', '>=', $inicioHoje)
            ->where('data_hora', '<', $fimHoje)
            ->whereIn('status', [
                'concluído',
                'concluido',
            ])
            ->count();

        // Normaliza o horario atual para UTC.
        $agoraBanco = FusoHorarioAgenda::paraBanco(
            $agora
        );

        // Busca os proximos cinco atendimentos ativos.
        $proximosAgendamentos = (clone $agendamentos)
            ->with([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->where(
                'data_hora',
                '>=',
                $agoraBanco
            )
            ->whereIn('status', [
                'pendente',
                'confirmado',
            ])
            ->orderBy('data_hora')
            ->orderBy('id')
            ->limit(5)
            ->get()
            ->map(function (Agendamento $agendamento) {
                return [
                    'id' => $agendamento->id,

                    // Retorna a data em UTC
                    // com fuso horario explicito.
                    'data_hora' =>
                        FusoHorarioAgenda::paraApi(
                            $agendamento->data_hora
                        ),

                    'pet_nome' =>
                        $agendamento->pet?->nome,

                    'tutor_nome' =>
                        $agendamento->pet?->tutor?->nome,

                    'status' =>
                        $agendamento->status,
                ];
            })
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'pets_com_agendamentos' =>
                    $petsComAgendamentos,

                'agendamentos_total' =>
                    $agendamentosTotal,

                'atendimentos_hoje' =>
                    $atendimentosHoje,

                'proximos_agendamentos' =>
                    $proximosAgendamentos,
            ],
        ]);
    }
}

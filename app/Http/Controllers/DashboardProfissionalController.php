<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardProfissionalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $veterinarioId = $request->user()->getKey();

        // A consulta base exige duas condições:
        // 1. O agendamento pertence ao veterinário.
        // 2. O tutor do pet também pertence a ele.
        $agendamentos = Agendamento::query()
            ->where('veterinario_id', $veterinarioId)
            ->whereHas(
                'pet.tutor',
                fn ($query) => $query->where(
                    'veterinario_id',
                    $veterinarioId
                )
            );

        $petsComAgendamentos = (clone $agendamentos)
            ->distinct()
            ->count('pet_id');

        $agendamentosTotal = (clone $agendamentos)
            ->count();

        $atendimentosHoje = (clone $agendamentos)
            ->whereDate(
                'data_hora',
                today()->toDateString()
            )
            ->whereIn('status', [
                'concluído',
                'concluido',
            ])
            ->count();

        $proximosAgendamentos = (clone $agendamentos)
            ->with([
                'pet:id,nome,tutor_id',
                'pet.tutor:id,nome,veterinario_id',
            ])
            ->where(
                'data_hora',
                '>=',
                now()->format('Y-m-d H:i:s')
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
                    'data_hora' => $agendamento
                        ->data_hora
                        ->format('Y-m-d\TH:i:s'),
                    'pet_nome' => $agendamento->pet?->nome,
                    'tutor_nome' =>
                        $agendamento->pet?->tutor?->nome,
                    'status' => $agendamento->status,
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

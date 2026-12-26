<?php

namespace App\Http\Controllers;

use App\Models\Agendamento;
use App\Services\FusoHorarioAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class DashboardProfissionalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $veterinarioId = $request->user()->getKey();

        // Garante que o agendamento e o tutor
        // pertencem ao veterinario autenticado.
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

        // Total historico de agendamentos.
        $agendamentosTotal = (clone $agendamentos)
            ->count();

        // Referencia unica de tempo.
        $agora = now();

        // Limites do dia operacional brasileiro em UTC.
        [$inicioHoje, $fimHoje] =
            FusoHorarioAgenda::limitesDia($agora);

        // Consulta base dos atendimentos do dia.
        $agendamentosHoje = (clone $agendamentos)
            ->where('data_hora', '>=', $inicioHoje)
            ->where('data_hora', '<', $fimHoje);

        // Consultas concluidas hoje.
        $atendimentosHoje = (clone $agendamentosHoje)
            ->whereIn('status', [
                'concluído',
                'concluido',
            ])
            ->count();

        // Consultas do dia ainda pendentes
        // ou confirmadas.
        $agendamentosAtivosHoje = (clone $agendamentosHoje)
            ->whereIn('status', [
                'pendente',
                'confirmado',
            ])
            ->count();

        // Normaliza o horario atual para UTC.
        $agoraBanco = FusoHorarioAgenda::paraBanco(
            $agora
        );

        // Busca os proximos cinco atendimentos ativos.
        $proximosAgendamentos = (clone $agendamentos)
            ->with([
                'pet:id,nome,especie,tutor_id,foto_url',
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
                $pet = $agendamento->pet;

                return [
                    'id' => $agendamento->id,

                    // Data UTC com fuso explicito.
                    'data_hora' =>
                        FusoHorarioAgenda::paraApi(
                            $agendamento->data_hora
                        ),

                    'pet_id' => $pet?->id,

                    'pet_nome' => $pet?->nome,

                    'pet_especie' => $pet?->especie,

                    // Utiliza o mesmo armazenamento
                    // publico utilizado pelo PetController.
                    'pet_foto_publica_url' =>
                        $pet?->foto_url
                            ? Storage::disk('public')->url(
                                $pet->foto_url
                            )
                            : null,

                    'tutor_nome' =>
                        $pet?->tutor?->nome,

                    'tipo' => $agendamento->tipo,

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

                'agendamentos_ativos_hoje' =>
                    $agendamentosAtivosHoje,

                'proximos_agendamentos' =>
                    $proximosAgendamentos,
            ],
        ]);
    }
}
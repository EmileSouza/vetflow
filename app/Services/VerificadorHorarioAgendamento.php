<?php

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Veterinario;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class VerificadorHorarioAgendamento
{
    public function validar(
        Veterinario $veterinario,
        Carbon $inicio,
        ?int $ignorarAgendamentoId = null,
        string $campoConflito = 'data_hora'
    ): void {
        $duracao = (int) (
            $veterinario->duracao_consulta_minutos ?: 30
        );

        // Normaliza o instante recebido para UTC.
        $inicioUtc = $inicio->copy()->setTimezone(
            FusoHorarioAgenda::FUSO_BANCO
        );

        $fimUtc = $inicioUtc->copy()->addMinutes($duracao);

        $inicioBanco = FusoHorarioAgenda::paraBanco(
            $inicioUtc
        );

        $fimBanco = FusoHorarioAgenda::paraBanco(
            $fimUtc
        );

        // Consultas canceladas nao ocupam mais o horario.
        $mesmoInicio = Agendamento::query()
            ->where(
                'veterinario_id',
                $veterinario->getKey()
            )
            ->when(
                $ignorarAgendamentoId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignorarAgendamentoId
                )
            )
            ->where('status', '!=', 'cancelado')
            ->where('data_hora', $inicioBanco)
            ->exists();

        if ($mesmoInicio) {
            throw ValidationException::withMessages([
                $campoConflito =>
                    'Ja existe um agendamento neste horario.',
            ]);
        }

        // Verifica sobreposicao utilizando datas em UTC.
        $limiteInicio = FusoHorarioAgenda::paraBanco(
            $inicioUtc->copy()->subMinutes($duracao)
        );

        $sobreposicao = Agendamento::query()
            ->where(
                'veterinario_id',
                $veterinario->getKey()
            )
            ->when(
                $ignorarAgendamentoId !== null,
                fn ($query) => $query->where(
                    'id',
                    '!=',
                    $ignorarAgendamentoId
                )
            )
            ->where('status', '!=', 'cancelado')
            ->where('data_hora', '<', $fimBanco)
            ->where('data_hora', '>', $limiteInicio)
            ->exists();

        if ($sobreposicao) {
            throw ValidationException::withMessages([
                $campoConflito =>
                    'Este periodo se sobrepoe a outra consulta.',
            ]);
        }

        // Verifica bloqueios armazenados em UTC.
        $bloqueado = $veterinario->bloqueios()
            ->where('inicio_em', '<', $fimBanco)
            ->where('fim_em', '>', $inicioBanco)
            ->exists();

        if ($bloqueado) {
            throw ValidationException::withMessages([
                'data_hora' =>
                    'O veterinario esta indisponivel neste periodo.',
            ]);
        }

        // Preserva a compatibilidade com profissionais
        // que nunca configuraram a disponibilidade.
        if (! $veterinario->disponibilidade_configurada) {
            return;
        }

        // O expediente semanal pertence ao horario local.
        $inicioLocal = FusoHorarioAgenda::paraLocal(
            $inicioUtc
        );

        $fimLocal = FusoHorarioAgenda::paraLocal(
            $fimUtc
        );

        // A consulta deve terminar no mesmo dia LOCAL.
        if (
            $inicioLocal->toDateString() !==
            $fimLocal->toDateString()
        ) {
            throw ValidationException::withMessages([
                'data_hora' =>
                    'A consulta precisa terminar no mesmo dia.',
            ]);
        }

        // Identifica o dia e os horarios locais.
        $diaSemana = $inicioLocal->dayOfWeek;

        $horaInicio = $inicioLocal->format('H:i:s');

        $horaFim = $fimLocal->format('H:i:s');

        // A consulta inteira deve caber no expediente.
        $dentroExpediente = $veterinario
            ->horariosDisponiveis()
            ->where('dia_semana', $diaSemana)
            ->where('hora_inicio', '<=', $horaInicio)
            ->where('hora_fim', '>=', $horaFim)
            ->exists();

        if (! $dentroExpediente) {
            throw ValidationException::withMessages([
                'data_hora' =>
                    'O horario escolhido esta fora do expediente.',
            ]);
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Veterinario;
use App\Services\FusoHorarioAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DisponibilidadeController extends Controller
{
    private function veterinarioAutenticado(
        Request $request
    ): Veterinario {
        $usuario = $request->user();

        abort_unless($usuario instanceof Veterinario, 403);

        return $usuario;
    }

    public function index(Request $request): JsonResponse
    {
        $veterinario = $this->veterinarioAutenticado(
            $request
        );

        return response()->json([
            'duracao_consulta_minutos' =>
                $veterinario->duracao_consulta_minutos,

            'disponibilidade_configurada' =>
                (bool) $veterinario->disponibilidade_configurada,

            'horarios' => $veterinario
                ->horariosDisponiveis()
                ->orderBy('dia_semana')
                ->orderBy('hora_inicio')
                ->get([
                    'id',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fim',
                ]),
        ]);
    }

    public function atualizarHorarios(
        Request $request
    ): JsonResponse {
        $veterinario = $this->veterinarioAutenticado(
            $request
        );

        $dados = $request->validate([
            'duracao_consulta_minutos' => [
                'required',
                'integer',
                'min:15',
                'max:240',
            ],

            // Uma agenda configurada e vazia fica fechada.
            'horarios' => [
                'present',
                'array',
                'max:42',
            ],

            'horarios.*' => [
                'required',
                'array:dia_semana,hora_inicio,hora_fim',
            ],

            'horarios.*.dia_semana' => [
                'required',
                'integer',
                'between:0,6',
            ],

            'horarios.*.hora_inicio' => [
                'required',
                'date_format:H:i',
            ],

            'horarios.*.hora_fim' => [
                'required',
                'date_format:H:i',
            ],
        ]);

        $duracao = (int) $dados[
            'duracao_consulta_minutos'
        ];

        $this->validarPeriodos(
            $dados['horarios'],
            $duracao
        );

        DB::transaction(function () use (
            $veterinario,
            $dados,
            $duracao
        ) {
            // Serializa operacoes relacionadas a agenda
            // do mesmo profissional.
            $registro = Veterinario::query()
                ->whereKey($veterinario->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Verifica a integridade antes de salvar.
            $this->validarConsultasExistentes(
                $registro,
                $dados['horarios'],
                $duracao
            );

            $registro->forceFill([
                'duracao_consulta_minutos' => $duracao,

                'disponibilidade_configurada' => true,
            ])->save();

            $registro->horariosDisponiveis()->delete();

            foreach ($dados['horarios'] as $periodo) {
                $registro
                    ->horariosDisponiveis()
                    ->create($periodo);
            }
        });

        $veterinario->refresh();

        return $this->index($request);
    }

    private function validarConsultasExistentes(
        Veterinario $veterinario,
        array $horarios,
        int $duracao
    ): void {
        // Utiliza o instante atual em UTC.
        $agoraUtc = now()->setTimezone(
            FusoHorarioAgenda::FUSO_BANCO
        );

        $duracaoAtual = (int) (
            $veterinario->duracao_consulta_minutos ?: 30
        );

        // Considera a maior duracao para identificar
        // consultas em andamento e possiveis conflitos.
        $limiteInicio = FusoHorarioAgenda::paraBanco(
            $agoraUtc->copy()->subMinutes(
                max($duracaoAtual, $duracao)
            )
        );

        // Protege consultas futuras e consultas
        // que ainda podem estar em andamento.
        // Consultas canceladas nao ocupam o expediente.
        $consultas = $veterinario->agendamentos()
            ->whereIn('status', [
                'pendente',
                'confirmado',
            ])
            ->where('data_hora', '>', $limiteInicio)
            ->orderBy('data_hora')
            ->get([
                'id',
                'data_hora',
            ]);

        $fimAnterior = null;

        foreach ($consultas as $consulta) {
            // Datas armazenadas no banco em UTC.
            $inicioUtc = FusoHorarioAgenda::lerBanco(
                $consulta->data_hora->format(
                    'Y-m-d H:i:s'
                )
            );

            // Calcula o termino previsto considerando
            // a duracao atualmente configurada.
            $fimAtualUtc = $inicioUtc
                ->copy()
                ->addMinutes($duracaoAtual);

            // Uma consulta em andamento nao pode
            // ter sua duracao modificada.
            if (
                $inicioUtc->lte($agoraUtc) &&
                $fimAtualUtc->gt($agoraUtc) &&
                $duracao !== $duracaoAtual
            ) {
                throw ValidationException::withMessages([
                    'duracao_consulta_minutos' => [
                        'Existe uma consulta em andamento. '
                        . 'Aguarde seu termino antes de '
                        . 'alterar a duracao das consultas.',
                    ],
                ]);
            }

            $fimUtc = $inicioUtc
                ->copy()
                ->addMinutes($duracao);

            // Ignora consultas cujo periodo ja terminou
            // tanto na duracao atual quanto na proposta.
            if (
                $fimAtualUtc->lte($agoraUtc) &&
                $fimUtc->lte($agoraUtc)
            ) {
                continue;
            }

            // Verifica sobreposicao entre consultas.
            if (
                $fimAnterior !== null &&
                $inicioUtc->lt($fimAnterior)
            ) {
                throw ValidationException::withMessages([
                    'duracao_consulta_minutos' => [
                        'A nova duracao faria consultas futuras '
                        . 'ou em andamento se sobreporem. '
                        . 'Reorganize os agendamentos '
                        . 'antes de salvar.',
                    ],
                ]);
            }

            // Converte para o horario local antes
            // de validar o expediente semanal.
            $inicioLocal = FusoHorarioAgenda::paraLocal(
                $inicioUtc
            );

            $fimLocal = FusoHorarioAgenda::paraLocal(
                $fimUtc
            );

            if (
                $inicioLocal->toDateString() !==
                $fimLocal->toDateString()
            ) {
                throw ValidationException::withMessages([
                    'horarios' => [
                        'Uma consulta futura ou em andamento '
                        . 'passaria da meia-noite. '
                        . 'Reorganize a agenda antes '
                        . 'de alterar o expediente.',
                    ],
                ]);
            }

            $dia = $inicioLocal->dayOfWeek;

            $horaInicio = $inicioLocal->format('H:i:s');

            $horaFim = $fimLocal->format('H:i:s');

            $dentroDeAlgumPeriodo = false;

            foreach ($horarios as $periodo) {
                if (
                    (int) $periodo['dia_semana'] === $dia &&
                    $periodo['hora_inicio'] . ':00'
                        <= $horaInicio &&
                    $periodo['hora_fim'] . ':00'
                        >= $horaFim
                ) {
                    $dentroDeAlgumPeriodo = true;
                    break;
                }
            }

            if (! $dentroDeAlgumPeriodo) {
                throw ValidationException::withMessages([
                    'horarios' => [
                        'Existe uma consulta futura ou em '
                        . 'andamento em '
                        . $inicioLocal->format(
                            'd/m/Y \a\s H:i'
                        )
                        . ' que ficaria fora do novo '
                        . 'expediente. Reorganize a agenda '
                        . 'antes de salvar.',
                    ],
                ]);
            }

            // Verifica se a nova duracao invade
            // algum bloqueio de disponibilidade.
            $inicioBanco = FusoHorarioAgenda::paraBanco(
                $inicioUtc
            );

            $fimBanco = FusoHorarioAgenda::paraBanco(
                $fimUtc
            );

            $temBloqueio = $veterinario
                ->bloqueios()
                ->where('inicio_em', '<', $fimBanco)
                ->where('fim_em', '>', $inicioBanco)
                ->exists();

            if ($temBloqueio) {
                throw ValidationException::withMessages([
                    'duracao_consulta_minutos' => [
                        'A consulta de '
                        . $inicioLocal->format(
                            'd/m/Y \a\s H:i'
                        )
                        . ' entraria em conflito com '
                        . 'um bloqueio de disponibilidade. '
                        . 'Reorganize a agenda antes '
                        . 'de salvar.',
                    ],
                ]);
            }

            $fimAnterior = $fimUtc;
        }
    }

    private function validarPeriodos(
        array $horarios,
        int $duracao
    ): void {
        $periodosPorDia = [];

        foreach ($horarios as $indice => $horario) {
            $inicio = $this->converterParaMinutos(
                $horario['hora_inicio']
            );

            $fim = $this->converterParaMinutos(
                $horario['hora_fim']
            );

            if ($fim <= $inicio) {
                throw ValidationException::withMessages([
                    "horarios.$indice.hora_fim" =>
                        'O fim deve ser posterior ao inicio.',
                ]);
            }

            if (($fim - $inicio) < $duracao) {
                throw ValidationException::withMessages([
                    "horarios.$indice.hora_fim" =>
                        'O periodo deve comportar '
                        . 'pelo menos uma consulta.',
                ]);
            }

            $dia = (int) $horario['dia_semana'];

            $periodosPorDia[$dia][] = [
                'indice' => $indice,
                'inicio' => $inicio,
                'fim' => $fim,
            ];
        }

        foreach ($periodosPorDia as $periodos) {
            usort(
                $periodos,
                fn ($a, $b) =>
                    $a['inicio'] <=> $b['inicio']
            );

            for ($i = 1; $i < count($periodos); $i++) {
                $anterior = $periodos[$i - 1];

                $atual = $periodos[$i];

                if ($atual['inicio'] < $anterior['fim']) {
                    throw ValidationException::withMessages([
                        "horarios.{$atual['indice']}.hora_inicio" =>
                            'Existem periodos sobrepostos '
                            . 'neste dia.',
                    ]);
                }
            }
        }
    }

    private function converterParaMinutos(
        string $hora
    ): int {
        [$horas, $minutos] = array_map(
            'intval',
            explode(':', $hora)
        );

        return ($horas * 60) + $minutos;
    }
}

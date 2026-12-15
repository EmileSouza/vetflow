<?php

namespace App\Http\Controllers;

use App\Models\BloqueioVeterinario;
use App\Models\Veterinario;
use App\Services\FusoHorarioAgenda;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BloqueioDisponibilidadeController extends Controller
{
    private function veterinario(
        Request $request
    ): Veterinario {
        $usuario = $request->user();

        abort_unless($usuario instanceof Veterinario, 403);

        return $usuario;
    }

    private function formatar(
        BloqueioVeterinario $bloqueio
    ): array {
        return [
            'id' => $bloqueio->id,

            // Mantem o formato local utilizado pela API
            // de disponibilidade nesta etapa.
            'inicio_em' => FusoHorarioAgenda::paraLocal(
                $bloqueio->inicio_em
            )->format('Y-m-d H:i'),

            'fim_em' => FusoHorarioAgenda::paraLocal(
                $bloqueio->fim_em
            )->format('Y-m-d H:i'),

            'motivo' => $bloqueio->motivo,
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $vet = $this->veterinario($request);

        $bloqueios = $vet->bloqueios()
            ->orderBy('inicio_em')
            ->get()
            ->map(
                fn ($bloqueio) =>
                    $this->formatar($bloqueio)
            );

        return response()->json([
            'bloqueios' => $bloqueios,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $vet = $this->veterinario($request);

        $dados = $request->validate([
            'inicio_em' => [
                'required',
                'date_format:Y-m-d H:i',
            ],

            'fim_em' => [
                'required',
                'date_format:Y-m-d H:i',
            ],

            'motivo' => [
                'nullable',
                'string',
                'max:255',
            ],
        ]);

        // Os horarios informados representam
        // o fuso local do veterinario.
        $inicioUtc = FusoHorarioAgenda::receber(
            $dados['inicio_em']
        );

        $fimUtc = FusoHorarioAgenda::receber(
            $dados['fim_em']
        );

        // Valida o periodo depois de converter
        // os dois horarios para o mesmo fuso.
        if ($fimUtc->lessThanOrEqualTo($inicioUtc)) {
            throw ValidationException::withMessages([
                'fim_em' => [
                    'O fim do bloqueio deve ser '
                    . 'posterior ao inicio.',
                ],
            ]);
        }

        // Normaliza as datas para armazenamento em UTC.
        $inicio = FusoHorarioAgenda::paraBanco(
            $inicioUtc
        );

        $fim = FusoHorarioAgenda::paraBanco(
            $fimUtc
        );

        $bloqueio = DB::transaction(function () use (
            $vet,
            $dados,
            $inicioUtc,
            $inicio,
            $fim
        ) {
            // Serializa operacoes da agenda
            // do mesmo profissional.
            $registro = Veterinario::query()
                ->whereKey($vet->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Impede bloqueios sobrepostos.
            $sobreposicao = $registro->bloqueios()
                ->where('inicio_em', '<', $fim)
                ->where('fim_em', '>', $inicio)
                ->exists();

            if ($sobreposicao) {
                throw ValidationException::withMessages([
                    'inicio_em' => [
                        'Ja existe um bloqueio '
                        . 'neste periodo.',
                    ],
                ]);
            }

            $duracao = (int) (
                $registro->duracao_consulta_minutos ?: 30
            );

            // Uma consulta pode comecar antes
            // do bloqueio e continuar durante ele.
            $limiteInicio = FusoHorarioAgenda::paraBanco(
                $inicioUtc
                    ->copy()
                    ->subMinutes($duracao)
            );

            // Considera somente consultas ativas.
            $temConsulta = $registro->agendamentos()
                ->whereIn('status', [
                    'pendente',
                    'confirmado',
                ])
                ->where('data_hora', '<', $fim)
                ->where('data_hora', '>', $limiteInicio)
                ->exists();

            if ($temConsulta) {
                throw ValidationException::withMessages([
                    'inicio_em' => [
                        'Existem consultas neste periodo. '
                        . 'Reagende ou cancele antes '
                        . 'de bloquea-lo.',
                    ],
                ]);
            }

            // Armazena o bloqueio em UTC.
            return $registro->bloqueios()->create([
                'inicio_em' => $inicio,

                'fim_em' => $fim,

                'motivo' => $dados['motivo'] ?? null,
            ]);
        });

        return response()->json([
            'bloqueio' => $this->formatar($bloqueio),
        ], 201);
    }

    public function destroy(
        Request $request,
        string $id
    ): Response {
        $vet = $this->veterinario($request);

        DB::transaction(function () use ($vet, $id) {
            // Utiliza o mesmo bloqueio transacional
            // das outras operacoes da agenda.
            $registro = Veterinario::query()
                ->whereKey($vet->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            // Impede excluir bloqueios
            // pertencentes a outro veterinario.
            $bloqueio = $registro
                ->bloqueios()
                ->findOrFail($id);

            $bloqueio->delete();
        });

        return response()->noContent();
    }
}

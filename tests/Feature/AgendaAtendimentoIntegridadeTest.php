<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendaAtendimentoIntegridadeTest extends TestCase
{
    use RefreshDatabase;

    private function criarVeterinario(
        int $numero = 1
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => "Veterinario Agenda {$numero}",
            'email' => "vet.agenda.integridade.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-AGENDA-{$numero}",
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);

        $vet->forceFill([
            'ativo' => true,
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'email_verified_at' => now(),
            'duracao_consulta_minutos' => 30,
            'disponibilidade_configurada' => true,
        ])->save();

        return $vet;
    }

    private function prepararCenario(): array
    {
        $vet = $this->criarVeterinario();

        $tutor = Tutor::create([
            'nome' => 'Tutor Agenda Teste',
            'cpf' => '000.000.001-01',
            'telefone' => '(31) 99999-9999',
            'email' => 'tutor.agenda.integridade@example.test',
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Thor',
            'especie' => 'Cachorro',
            'raca' => 'Golden Retriever',
            'tutor_id' => $tutor->id,
        ]);

        $dia = Carbon::now('America/Sao_Paulo')
            ->addDays(10)
            ->startOfDay();

        $vet->horariosDisponiveis()->create([
            'dia_semana' => $dia->dayOfWeek,
            'hora_inicio' => '08:00',
            'hora_fim' => '17:00',
        ]);

        Sanctum::actingAs($vet);

        return [$vet, $pet, $dia];
    }

    private function criarAgendamento(
        Veterinario $vet,
        Pet $pet,
        Carbon $horario,
        string $status = 'confirmado'
    ): Agendamento {
        return Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $horario->copy()
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s'),
            'status' => $status,
            'tipo' => 'Consulta',
        ]);
    }

    private function iniciarAtendimento(
        Agendamento $agendamento
    ): int {
        $resposta = $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $agendamento->pet_id,
                'agendamento_id' => $agendamento->id,
                'motivo' => 'Consulta de teste',
                'observacoes' => 'Atendimento iniciado',
            ]
        )->assertCreated();

        return (int) $resposta->json('id');
    }

    public function test_cancela_agendamentos_pendentes_e_confirmados(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        foreach (['pendente', 'confirmado'] as $i => $status) {
            $agendamento = $this->criarAgendamento(
                $vet,
                $pet,
                $dia->copy()->setTime(9 + $i, 0),
                $status
            );

            $this->postJson(
                "/api/agendamentos/{$agendamento->id}/cancelar",
                [
                    'motivo' => 'Solicitacao do tutor',
                ]
            )->assertOk();

            $this->assertDatabaseHas('agendamentos', [
                'id' => $agendamento->id,
                'status' => 'cancelado',
                'motivo_cancelamento' => 'Solicitacao do tutor',
                'horario_reservado' => null,
            ]);

            $this->getJson(
                "/api/agendamentos/{$agendamento->id}"
            )
                ->assertOk()
                ->assertJsonPath('status', 'cancelado')
                ->assertJsonPath(
                    'motivo_cancelamento',
                    'Solicitacao do tutor'
                );
        }

        $this->assertDatabaseCount('agendamentos', 2);
    }

    public function test_cancelamento_exige_motivo_valido(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        foreach ([
            [],
            ['motivo' => ''],
            ['motivo' => 'ab'],
            ['motivo' => '   '],
            ['motivo' => str_repeat('A', 501)],
        ] as $dados) {
            $this->postJson(
                "/api/agendamentos/{$agendamento->id}/cancelar",
                $dados
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['motivo']);
        }

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
            'motivo_cancelamento' => null,
        ]);
    }

    public function test_nao_cancela_agendamentos_encerrados(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        foreach (['concluido', 'cancelado'] as $i => $status) {
            $agendamento = $this->criarAgendamento(
                $vet,
                $pet,
                $dia->copy()->setTime(9 + $i, 0),
                $status
            );

            $this->postJson(
                "/api/agendamentos/{$agendamento->id}/cancelar",
                [
                    'motivo' => 'Tentativa de cancelamento',
                ]
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['status']);

            $this->assertDatabaseHas('agendamentos', [
                'id' => $agendamento->id,
                'status' => $status,
            ]);
        }
    }

    public function test_cancelamento_pela_api_libera_horario(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()->setTime(9, 0);

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $horario
        );

        $this->postJson(
            "/api/agendamentos/{$agendamento->id}/cancelar",
            [
                'motivo' => 'Tutor solicitou cancelamento',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'cancelado',
            'horario_reservado' => null,
        ]);

        $this->postJson('/api/agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $horario->toIso8601String(),
            'status' => 'confirmado',
            'tipo' => 'Retorno',
        ])->assertCreated();

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'status' => 'confirmado',
            'data_hora' => $horario->copy()
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s'),
        ]);

        $this->assertDatabaseCount('agendamentos', 2);
    }

    public function test_outro_veterinario_nao_pode_cancelar(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $outroVet = $this->criarVeterinario(2);

        Sanctum::actingAs($outroVet);

        $this->postJson(
            "/api/agendamentos/{$agendamento->id}/cancelar",
            [
                'motivo' => 'Cancelamento indevido',
            ]
        )->assertNotFound();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
            'motivo_cancelamento' => null,
        ]);
    }

    public function test_agenda_identifica_atendimento_em_andamento(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        // Antes de iniciar.
        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath(
                'data.0.id',
                $agendamento->id
            )
            ->assertJsonPath(
                'data.0.atendimento_em_andamento',
                false
            );

        $prontuarioId = $this->iniciarAtendimento(
            $agendamento
        );

        // Depois de iniciar.
        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath(
                'data.0.atendimento_em_andamento',
                true
            )
            ->assertJsonPath(
                'data.0.status',
                'confirmado'
            );

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'agendamento_id' => $agendamento->id,
            'status' => 'rascunho',
        ]);

        // Finaliza o atendimento.
        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )->assertOk();

        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonPath(
                'data.0.atendimento_em_andamento',
                false
            )
            ->assertJsonPath(
                'data.0.status',
                'concluido'
            );
    }

    public function test_atendimento_iniciado_nao_pode_ser_cancelado_nem_reagendado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()->setTime(9, 0);

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $horario
        );

        $prontuarioId = $this->iniciarAtendimento(
            $agendamento
        );

        $this->postJson(
            "/api/agendamentos/{$agendamento->id}/cancelar",
            [
                'motivo' => 'Tentativa de cancelamento',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['agendamento_id']);

        $this->putJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dia->copy()
                    ->setTime(11, 0)
                    ->toIso8601String(),
                'motivo_remarcacao' => 'Tentativa de reagendamento',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
            'data_hora' => $horario->copy()
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s'),
            'motivo_cancelamento' => null,
        ]);

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'agendamento_id' => $agendamento->id,
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    public function test_nao_inicia_atendimento_cancelado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0),
            'cancelado'
        );

        $this->postJson('/api/prontuarios/rascunhos', [
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'motivo' => 'Tentativa de iniciar consulta',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'agendamento_id',
            ]);

        $this->assertDatabaseCount('prontuarios', 0);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'cancelado',
        ]);
    }

    public function test_permite_bloqueio_sem_sobreposicao(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 30)
        );

        $inicio = $dia->copy()
            ->setTime(14, 0)
            ->format('Y-m-d H:i');

        $fim = $dia->copy()
            ->setTime(16, 0)
            ->format('Y-m-d H:i');

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => $inicio,
            'fim_em' => $fim,
            'motivo' => 'Compromisso',
        ])
            ->assertCreated()
            ->assertJsonPath('bloqueio.inicio_em', $inicio)
            ->assertJsonPath('bloqueio.fim_em', $fim);

        // A consulta termina exatamente as 10h.
        // Um bloqueio iniciado as 10h deve ser permitido.
        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => $dia->copy()
                ->setTime(10, 0)
                ->format('Y-m-d H:i'),

            'fim_em' => $dia->copy()
                ->setTime(11, 0)
                ->format('Y-m-d H:i'),
        ])->assertCreated();

        $this->getJson('/api/disponibilidade/bloqueios')
            ->assertOk()
            ->assertJsonCount(2, 'bloqueios');
    }

    public function test_rejeita_bloqueio_que_invade_consulta(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 30)
        );

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => $dia->copy()
                ->setTime(9, 45)
                ->format('Y-m-d H:i'),

            'fim_em' => $dia->copy()
                ->setTime(11, 0)
                ->format('Y-m-d H:i'),

            'motivo' => 'Bloqueio conflitante',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['inicio_em']);

        $this->getJson('/api/disponibilidade/bloqueios')
            ->assertOk()
            ->assertJsonCount(0, 'bloqueios');
    }

    public function test_consulta_cancelada_nao_impede_bloqueio(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 30)
        );

        $this->postJson(
            "/api/agendamentos/{$agendamento->id}/cancelar",
            [
                'motivo' => 'Solicitacao do tutor',
            ]
        )->assertOk();

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => $dia->copy()
                ->setTime(9, 0)
                ->format('Y-m-d H:i'),

            'fim_em' => $dia->copy()
                ->setTime(11, 0)
                ->format('Y-m-d H:i'),
        ])->assertCreated();

        $this->getJson('/api/disponibilidade/bloqueios')
            ->assertOk()
            ->assertJsonCount(1, 'bloqueios');

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'cancelado',
        ]);
    }

    public function test_bloqueio_de_varios_dias_respeita_limites(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $ultimoDia = $dia->copy()->addDay();

        $diaSeguinte = $dia->copy()->addDays(2);

        foreach ([$ultimoDia, $diaSeguinte] as $data) {
            $vet->horariosDisponiveis()->create([
                'dia_semana' => $data->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '17:00',
            ]);
        }

        // Bloqueia dois dias completos.
        // O fim exclusivo representa a meia-noite
        // do primeiro dia fora do bloqueio.
        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => $dia->format('Y-m-d H:i'),
            'fim_em' => $diaSeguinte->format('Y-m-d H:i'),
            'motivo' => 'Ferias',
        ])->assertCreated();

        $this->postJson('/api/agendamentos', [
            'pet_id' => $pet->id,
            'data_hora' => $ultimoDia->copy()
                ->setTime(9, 0)
                ->toIso8601String(),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ])->assertUnprocessable();

        $this->postJson('/api/agendamentos', [
            'pet_id' => $pet->id,
            'data_hora' => $diaSeguinte->copy()
                ->setTime(9, 0)
                ->toIso8601String(),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ])->assertCreated();

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_historico_contabiliza_apenas_consultas_finalizadas(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        // Outro paciente com o mesmo nome.
        $outroPet = Pet::create([
            'nome' => $pet->nome,
            'especie' => 'Cachorro',
            'tutor_id' => $pet->tutor_id,
        ]);

        $agendamento1 = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $agendamento2 = $this->criarAgendamento(
            $vet,
            $pet,
            $dia->copy()->setTime(10, 0)
        );

        $finalizadoId = $this->iniciarAtendimento(
            $agendamento1
        );

        $this->postJson(
            "/api/prontuarios/{$finalizadoId}/finalizar"
        )->assertOk();

        $rascunhoId = $this->iniciarAtendimento(
            $agendamento2
        );

        // Somente a consulta finalizada entra no contador.
        $this->getJson("/api/pets/{$pet->id}")
            ->assertOk()
            ->assertJsonPath('consultas_realizadas', 1);

        // Pacientes homonimos possuem historicos distintos.
        $this->getJson("/api/pets/{$outroPet->id}")
            ->assertOk()
            ->assertJsonPath('consultas_realizadas', 0);

        // A central recebe os dois registros clinicos.
        $resposta = $this->getJson('/api/prontuarios')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $registros = collect($resposta->json('data'))
            ->keyBy('id');

        $this->assertEquals(
            $pet->id,
            $registros[$finalizadoId]['pet_id']
        );

        $this->assertEquals(
            $pet->id,
            $registros[$rascunhoId]['pet_id']
        );

        $this->assertSame(
            'finalizado',
            $registros[$finalizadoId]['status']
        );

        $this->assertSame(
            'rascunho',
            $registros[$rascunhoId]['status']
        );
    }

}

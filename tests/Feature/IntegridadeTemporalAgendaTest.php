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

class IntegridadeTemporalAgendaTest extends TestCase
{
    use RefreshDatabase;

    private function prepararCenario(): array
    {
        $veterinario = Veterinario::create([
            'nome' => 'Dra. Integridade Temporal',
            'email' => 'temporal@vetflow.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-TEMPORAL',
        ]);

        $veterinario->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
            'duracao_consulta_minutos' => 30,
            'disponibilidade_configurada' => true,
        ])->save();

        // Segunda-feira, das 08:00 as 18:00.
        $veterinario->horariosDisponiveis()->create([
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fim' => '18:00',
        ]);

        $tutor = Tutor::create([
            'nome' => 'Tutor Temporal',
            'cpf' => '111.111.111-11',
            'telefone' => '1111',
            'email' => 'tutor@vetflow.test',
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $veterinario->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($veterinario);

        return [$veterinario, $pet];
    }

    private function definirAgora(
        string $horario = '14:20:00'
    ): void {
        // Segunda-feira, 21/12/2026.
        $this->travelTo(
            Carbon::parse(
                "2026-12-21 {$horario}",
                'America/Sao_Paulo'
            )
        );
    }

    private function criarConsulta(
        Veterinario $vet,
        Pet $pet,
        string $horario = '14:00:00',
        string $status = 'confirmado'
    ): Agendamento {
        $dataUtc = Carbon::parse(
            "2026-12-21 {$horario}",
            'America/Sao_Paulo'
        )->setTimezone('UTC');

        return Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataUtc->format(
                'Y-m-d H:i:s'
            ),
            'status' => $status,
            'tipo' => 'Consulta',
        ]);
    }

    private function expedientePadrao(): array
    {
        return [[
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fim' => '18:00',
        ]];
    }

    private function dadosAgendamento(
        Veterinario $vet,
        Pet $pet,
        string $dataHora
    ): array {
        return [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataHora,
            'status' => 'pendente',
            'tipo' => 'Consulta',
        ];
    }

    private function verificarExpedienteOriginal(
        Veterinario $vet
    ): void {
        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 30,
            'disponibilidade_configurada' => 1,
        ]);

        $this->assertDatabaseHas(
            'veterinario_horarios',
            [
                'veterinario_id' => $vet->id,
                'dia_semana' => 1,
                'hora_inicio' => '08:00:00',
                'hora_fim' => '18:00:00',
            ]
        );
    }

    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    // ==========================================
    // CONSULTAS EM ANDAMENTO
    // ==========================================

    // CT-TEMP-001
    public function test_nao_fecha_agenda_com_consulta_em_andamento(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $consulta = $this->criarConsulta($vet, $pet);

        // Agora: 14:20.
        // Consulta: 14:00 as 14:30.

        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 30,
                'horarios' => [],
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'horarios',
            ]);

        $this->verificarExpedienteOriginal($vet);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consulta->id,
            'status' => 'confirmado',
            'data_hora' => '2026-12-21 17:00:00',
        ]);
    }

    // CT-TEMP-002
    public function test_nao_reduz_duracao_durante_consulta(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $this->criarConsulta($vet, $pet);

        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 15,
                'horarios' => $this->expedientePadrao(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duracao_consulta_minutos',
            ]);

        $this->verificarExpedienteOriginal($vet);
    }

    // CT-TEMP-003
    public function test_nao_aumenta_duracao_durante_consulta(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $this->criarConsulta($vet, $pet);

        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 60,
                'horarios' => $this->expedientePadrao(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duracao_consulta_minutos',
            ]);

        $this->verificarExpedienteOriginal($vet);
    }

    // CT-TEMP-004
    public function test_permite_alteracao_que_preserva_consulta_em_andamento(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $consulta = $this->criarConsulta($vet, $pet);

        // Modifica o expediente sem prejudicar
        // a consulta das 14:00 as 14:30.
        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 30,
                'horarios' => [[
                    'dia_semana' => 1,
                    'hora_inicio' => '13:00',
                    'hora_fim' => '17:00',
                ]],
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'duracao_consulta_minutos',
                30
            )
            ->assertJsonPath(
                'disponibilidade_configurada',
                true
            );

        $this->assertDatabaseHas(
            'veterinario_horarios',
            [
                'veterinario_id' => $vet->id,
                'hora_inicio' => '13:00:00',
                'hora_fim' => '17:00:00',
            ]
        );

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consulta->id,
            'status' => 'confirmado',
            'data_hora' => '2026-12-21 17:00:00',
        ]);
    }

    // CT-TEMP-005
    public function test_permite_fechar_expediente_apos_termino_previsto(): void
    {
        // A consulta termina exatamente as 14:30.
        $this->definirAgora('14:30:00');

        [$vet, $pet] = $this->prepararCenario();

        $consulta = $this->criarConsulta($vet, $pet);

        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 30,
                'horarios' => [],
            ]
        )
            ->assertOk()
            ->assertJsonCount(0, 'horarios');

        $this->assertDatabaseMissing(
            'veterinario_horarios',
            [
                'veterinario_id' => $vet->id,
            ]
        );

        // Fechar o expediente nao exclui o historico.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $consulta->id,
            'status' => 'confirmado',
        ]);
    }

    // ==========================================
    // CRIACAO DE AGENDAMENTOS
    // ==========================================

    // CT-TEMP-006
    public function test_nao_cria_agendamento_no_passado(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                '2026-12-21T14:00:00'
            )
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);

        $this->assertDatabaseCount('agendamentos', 0);
    }

    // CT-TEMP-007
    public function test_nao_cria_agendamento_no_instante_atual(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                '2026-12-21T14:20:00'
            )
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);

        $this->assertDatabaseCount('agendamentos', 0);
    }

    // CT-TEMP-008
    public function test_cria_agendamento_futuro_valido(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                '2026-12-21T15:00:00'
            )
        )
            ->assertCreated()
            ->assertJsonPath(
                'data_hora',
                '2026-12-21T18:00:00.000000Z'
            );

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => '2026-12-21 18:00:00',
            'status' => 'pendente',
        ]);
    }

    // CT-TEMP-009
    public function test_rejeita_horario_passado_com_fuso_explicito(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        // Agora: 14:20 no Brasil, 17:20 UTC.
        // Todos representam 14:00 no Brasil.
        $horarios = [
            '2026-12-21T14:00:00-03:00',
            '2026-12-21T17:00:00Z',
            '2026-12-21T19:00:00+02:00',
        ];

        foreach ($horarios as $horario) {
            $this->postJson(
                '/api/agendamentos',
                $this->dadosAgendamento(
                    $vet,
                    $pet,
                    $horario
                )
            )
                ->assertUnprocessable()
                ->assertJsonValidationErrors([
                    'data_hora',
                ]);
        }

        $this->assertDatabaseCount('agendamentos', 0);
    }

    // ==========================================
    // CENARIOS COMPLEMENTARES
    // ==========================================

    // CT-TEMP-010
    public function test_consulta_cancelada_em_andamento_nao_bloqueia_expediente(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $consulta = $this->criarConsulta(
            $vet,
            $pet,
            '14:00:00',
            'cancelado'
        );

        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 30,
                'horarios' => [],
            ]
        )
            ->assertOk()
            ->assertJsonCount(0, 'horarios');

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consulta->id,
            'status' => 'cancelado',
        ]);
    }

    // CT-TEMP-011
    public function test_ampliar_duracao_nao_pode_reintroduzir_conflito_recente(): void
    {
        // A consulta das 14:00 terminou as 14:30.
        // Agora sao 14:40.
        $this->definirAgora('14:40:00');

        [$vet, $pet] = $this->prepararCenario();

        $this->criarConsulta(
            $vet,
            $pet,
            '14:00:00'
        );

        $this->criarConsulta(
            $vet,
            $pet,
            '14:50:00'
        );

        // Aumentar para 60 minutos faria a primeira
        // consulta se sobrepor a consulta das 14:50.
        $this->putJson(
            '/api/disponibilidade/horarios',
            [
                'duracao_consulta_minutos' => 60,
                'horarios' => $this->expedientePadrao(),
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duracao_consulta_minutos',
            ]);

        $this->verificarExpedienteOriginal($vet);

        $this->assertDatabaseCount('agendamentos', 2);
    }

    // CT-TEMP-012
    public function test_nao_reagenda_para_horario_passado(): void
    {
        $this->definirAgora();

        [$vet, $pet] = $this->prepararCenario();

        $consulta = $this->criarConsulta(
            $vet,
            $pet,
            '16:00:00'
        );

        $this->patchJson(
            "/api/agendamentos/{$consulta->id}",
            [
                'data_hora' => '2026-12-21T13:00:00',
                'motivo_remarcacao' => 'Solicitacao do tutor',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consulta->id,
            'data_hora' => '2026-12-21 19:00:00',
            'status' => 'confirmado',
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }
}

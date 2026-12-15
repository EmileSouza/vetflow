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

class IntegracaoAgendaDisponibilidadeTest extends TestCase
{
    use RefreshDatabase;

    private function prepararCenario(): array
    {
        $vet = Veterinario::create([
            'nome' => 'Dra. Teste',
            'email' => 'vet-integracao@teste.com',
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-INTEGRACAO',
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        $tutor = Tutor::create([
            'nome' => 'Ana',
            'cpf' => '111.111.111-11',
            'telefone' => '1111',
            'email' => 'ana-integracao@teste.com',
            'endereco' => 'Rua X',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($vet);

        $segunda = Carbon::now('America/Sao_Paulo')
            ->addWeeks(2)
            ->startOfWeek(Carbon::MONDAY);

        return [
            $vet,
            $pet,
            $segunda->format('Y-m-d'),
        ];
    }

    private function dataBanco(
        string $dataLocal
    ): string {
        return Carbon::parse(
            $dataLocal,
            'America/Sao_Paulo'
        )
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');
    }

    private function configurarSegunda(
        Veterinario $vet,
        int $duracao = 30
    ): void {
        $vet->forceFill([
            'disponibilidade_configurada' => true,
            'duracao_consulta_minutos' => $duracao,
        ])->save();

        $vet->horariosDisponiveis()->create([
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fim' => '12:00',
        ]);
    }

    private function dados(
        int $petId,
        string $dia,
        string $hora
    ): array {
        return [
            'pet_id' => $petId,
            'data_hora' => "$dia $hora:00",
            'status' => 'pendente',
        ];
    }

    public function test_permite_consulta_dentro_do_expediente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:00')
        )->assertCreated();

        // Confirma armazenamento em UTC.
        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco(
                "$dia 09:00:00"
            ),
            'status' => 'pendente',
        ]);
    }

    public function test_rejeita_consulta_fora_do_expediente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '12:00')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);
    }

    public function test_rejeita_consulta_que_ultrapassa_o_fim_do_expediente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet, 45);

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '11:30')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);
    }

    public function test_rejeita_dia_sem_expediente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $terca = Carbon::parse(
            $dia,
            'America/Sao_Paulo'
        )
            ->addDay()
            ->format('Y-m-d');

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $terca, '09:00')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);
    }

    public function test_rejeita_consulta_que_encosta_em_bloqueio(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        // Bloqueio das 10:00 as 11:00 locais.
        $vet->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                "$dia 10:00:00"
            ),

            'fim_em' => $this->dataBanco(
                "$dia 11:00:00"
            ),
        ]);

        // Consulta das 09:45 as 10:15.
        // Existe uma sobreposicao de 15 minutos.
        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:45')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);

        $this->assertDatabaseCount('agendamentos', 0);
    }

    public function test_rejeita_sobreposicao_mesmo_com_inicio_diferente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:00')
        )->assertCreated();

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:15')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'veterinario_id',
            ]);

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_permite_consultas_contiguas_sem_sobreposicao(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:00')
        )->assertCreated();

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:30')
        )->assertCreated();

        $this->assertDatabaseCount('agendamentos', 2);
    }

    public function test_nao_permite_remarcar_para_periodo_bloqueado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,

            'data_hora' => $this->dataBanco(
                "$dia 09:00:00"
            ),

            'status' => 'confirmado',
        ]);

        $vet->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                "$dia 10:00:00"
            ),

            'fim_em' => $this->dataBanco(
                "$dia 11:00:00"
            ),
        ]);

        $this->putJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => "$dia 10:00:00",
                'motivo_remarcacao' => 'Mudanca de horario',
            ]
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);

        // A consulta original deve ser preservada.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $this->dataBanco(
                "$dia 09:00:00"
            ),
            'status' => 'confirmado',
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    public function test_permite_remarcacao_valida_e_registra_historico(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->configurarSegunda($vet);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,

            'data_hora' => $this->dataBanco(
                "$dia 09:00:00"
            ),

            'status' => 'confirmado',
        ]);

        $this->putJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => "$dia 10:00:00",
                'motivo_remarcacao' => 'Solicitacao do tutor',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $this->dataBanco(
                "$dia 10:00:00"
            ),
            'status' => 'confirmado',
        ]);

        $this->assertDatabaseHas(
            'agendamento_remarcacoes',
            [
                'agendamento_id' => $agendamento->id,
                'veterinario_id' => $vet->id,

                'data_hora_anterior' =>
                    $this->dataBanco("$dia 09:00:00"),

                'data_hora_nova' =>
                    $this->dataBanco("$dia 10:00:00"),

                'motivo' => 'Solicitacao do tutor',
            ]
        );

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            1
        );
    }

    public function test_compatibilidade_com_profissional_nao_configurado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->assertFalse(
            (bool) $vet->disponibilidade_configurada
        );

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:00')
        )->assertCreated();
    }

    public function test_agenda_vazia_configurada_nao_aceita_novas_consultas(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,
            'horarios' => [],
        ])
            ->assertOk()
            ->assertJsonPath(
                'disponibilidade_configurada',
                true
            );

        $this->postJson(
            '/api/agendamentos',
            $this->dados($pet->id, $dia, '09:00')
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'data_hora',
            ]);
    }
}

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

class DisponibilidadeIntegridadeTest extends TestCase
{
    use RefreshDatabase;

    private function prepararCenario(): array
    {
        $veterinario = Veterinario::create([
            'nome' => 'Dra. Teste',
            'email' => 'integridade@vetflow.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-INTEGRIDADE',
        ]);

        $veterinario->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
            'duracao_consulta_minutos' => 30,
        ])->save();

        $tutor = Tutor::create([
            'nome' => 'Tutor Teste',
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

    private function diaFuturo(): Carbon
    {
        return Carbon::now('America/Sao_Paulo')
            ->addDays(10)
            ->startOfDay();
    }

    private function dataBanco(
        Carbon $data
    ): string {
        return $data->copy()
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');
    }

    private function agendar(
        Veterinario $veterinario,
        Pet $pet,
        Carbon $dataHora,
        string $status = 'confirmado'
    ): Agendamento {
        return Agendamento::create([
            'veterinario_id' => $veterinario->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco($dataHora),
            'status' => $status,
            'tipo' => 'Consulta',
        ]);
    }

    // CT-INT-001
    // Nao permite fechar uma agenda com consulta futura.
    public function test_nao_fecha_agenda_com_consulta_futura(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,
            'horarios' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'horarios',
            ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'disponibilidade_configurada' => 0,
        ]);
    }

    // CT-INT-002
    // Nao remove expediente que possui consulta.
    public function test_nao_remove_periodo_que_tem_consulta_futura(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $vet->forceFill([
            'disponibilidade_configurada' => true,
        ])->save();

        $vet->horariosDisponiveis()->create([
            'dia_semana' => $dia->dayOfWeek,
            'hora_inicio' => '08:00',
            'hora_fim' => '12:00',
        ]);

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '13:00',
                'hora_fim' => '17:00',
            ]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'horarios',
            ]);

        $this->assertDatabaseHas('veterinario_horarios', [
            'veterinario_id' => $vet->id,
            'hora_inicio' => '08:00:00',
            'hora_fim' => '12:00:00',
        ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 30,
        ]);
    }

    // CT-INT-003
    // Nao permite aumentar a duracao e sobrepor consultas.
    public function test_nao_permite_duracao_que_sobreponha_consultas_futuras(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 30)
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 45,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '12:00',
            ]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duracao_consulta_minutos',
            ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 30,
        ]);

        $this->assertDatabaseCount(
            'agendamentos',
            2
        );
    }

    // CT-INT-004
    // Nao permite ultrapassar o fim do expediente.
    public function test_nao_aumenta_duracao_se_consulta_ultrapassar_expediente(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(11, 30)
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 45,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '12:00',
            ]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'horarios',
            ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 30,
        ]);
    }

    // CT-INT-005
    // Permite alteracao quando nao existe conflito.
    public function test_permite_alteracao_que_preserva_consultas_futuras(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 45,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '12:00',
            ]],
        ])
            ->assertOk()
            ->assertJsonPath(
                'duracao_consulta_minutos',
                45
            )
            ->assertJsonPath(
                'disponibilidade_configurada',
                true
            );

        $this->assertDatabaseHas('veterinario_horarios', [
            'veterinario_id' => $vet->id,
            'dia_semana' => $dia->dayOfWeek,
            'hora_inicio' => '08:00:00',
            'hora_fim' => '12:00:00',
        ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 45,
        ]);
    }

    // CT-INT-006
    // Consultas canceladas nao impedem fechar a agenda.
    public function test_consulta_cancelada_nao_impede_fechar_agenda(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $agendamento = $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0),
            'cancelado'
        );

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,
            'horarios' => [],
        ])
            ->assertOk()
            ->assertJsonPath(
                'disponibilidade_configurada',
                true
            )
            ->assertJsonCount(0, 'horarios');

        // Preserva o historico da consulta cancelada.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'cancelado',
        ]);
    }

    // CT-INT-007 - NOVO
    // Nao permite aumentar a duracao quando
    // a consulta passa a invadir um bloqueio.
    public function test_nao_aumenta_duracao_se_invade_bloqueio(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $vet->forceFill([
            'disponibilidade_configurada' => true,
        ])->save();

        $vet->horariosDisponiveis()->create([
            'dia_semana' => $dia->dayOfWeek,
            'hora_inicio' => '08:00',
            'hora_fim' => '12:00',
        ]);

        // Consulta das 09:00 as 09:30.
        $agendamento = $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        // Bloqueio das 09:45 as 10:30.
        $bloqueio = $vet->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                $dia->copy()->setTime(9, 45)
            ),

            'fim_em' => $this->dataBanco(
                $dia->copy()->setTime(10, 30)
            ),

            'motivo' => 'Compromisso pessoal',
        ]);

        // Uma duracao de 60 minutos faria a consulta
        // terminar as 10:00, invadindo o bloqueio.
        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 60,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '13:00',
            ]],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'duracao_consulta_minutos',
            ]);

        // A duracao anterior deve permanecer.
        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 30,
        ]);

        // O expediente anterior deve permanecer.
        $this->assertDatabaseHas('veterinario_horarios', [
            'veterinario_id' => $vet->id,
            'dia_semana' => $dia->dayOfWeek,
            'hora_inicio' => '08:00:00',
            'hora_fim' => '12:00:00',
        ]);

        // Nenhuma consulta ou bloqueio pode ser perdido.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
            'data_hora' => $this->dataBanco(
                $dia->copy()->setTime(9, 0)
            ),
        ]);

        $this->assertDatabaseHas(
            'veterinario_bloqueios',
            [
                'id' => $bloqueio->id,
            ]
        );
    }

    // CT-INT-008 - NOVO
    // Permite terminar exatamente no inicio do bloqueio.
    public function test_permite_duracao_que_termina_no_inicio_do_bloqueio(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dia = $this->diaFuturo();

        $this->agendar(
            $vet,
            $pet,
            $dia->copy()->setTime(9, 0)
        );

        $vet->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                $dia->copy()->setTime(9, 45)
            ),

            'fim_em' => $this->dataBanco(
                $dia->copy()->setTime(10, 30)
            ),

            'motivo' => 'Compromisso pessoal',
        ]);

        // Consulta termina exatamente as 09:45.
        // Nao existe sobreposicao com o bloqueio.
        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 45,

            'horarios' => [[
                'dia_semana' => $dia->dayOfWeek,
                'hora_inicio' => '08:00',
                'hora_fim' => '12:00',
            ]],
        ])
            ->assertOk()
            ->assertJsonPath(
                'duracao_consulta_minutos',
                45
            );

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'duracao_consulta_minutos' => 45,
        ]);

        $this->assertDatabaseCount(
            'agendamentos',
            1
        );

        $this->assertDatabaseCount(
            'veterinario_bloqueios',
            1
        );
    }
}

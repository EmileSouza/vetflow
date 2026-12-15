<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ReutilizacaoHorarioCanceladoTest extends TestCase
{
    use RefreshDatabase;

    private function prepararCenario(): array
    {
        $vet = Veterinario::create([
            'nome' => 'Dra. Teste',
            'email' => 'cancelamento@vetflow.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-CANCELAMENTO',
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
            'duracao_consulta_minutos' => 30,
            'disponibilidade_configurada' => true,
        ])->save();

        $tutor = Tutor::create([
            'nome' => 'Tutor Teste',
            'cpf' => '111.111.111-11',
            'telefone' => '1111',
            'email' => 'tutor@vetflow.test',
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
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

    private function criarAgendamento(
        Veterinario $vet,
        Pet $pet,
        string $dataHora,
        string $status
    ): Agendamento {
        return Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,

            // Registros diretos no banco utilizam UTC.
            'data_hora' => $this->dataBanco($dataHora),

            'status' => $status,
            'tipo' => 'Consulta',
        ]);
    }

    private function dadosAgendamento(
        Veterinario $vet,
        Pet $pet,
        string $dataHora
    ): array {
        return [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,

            // O formulario envia o horario local.
            'data_hora' => $dataHora,

            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ];
    }

    public function test_permite_reutilizar_horario_cancelado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $cancelado = $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'cancelado'
        );

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                $horario
            )
        )->assertCreated();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $cancelado->id,
            'status' => 'cancelado',
            'data_hora' => $this->dataBanco($horario),
            'horario_reservado' => null,
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'data_hora' => $this->dataBanco($horario),
            'status' => 'confirmado',
            'horario_reservado' =>
                $this->dataBanco($horario),
        ]);

        $this->assertDatabaseCount('agendamentos', 2);
    }

    public function test_permite_varios_cancelados_no_mesmo_horario(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        for ($i = 0; $i < 3; $i++) {
            $this->criarAgendamento(
                $vet,
                $pet,
                $horario,
                'cancelado'
            );
        }

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                $horario
            )
        )->assertCreated();

        $this->assertDatabaseCount('agendamentos', 4);

        $this->assertSame(
            3,
            Agendamento::query()
                ->where('status', 'cancelado')
                ->where(
                    'data_hora',
                    $this->dataBanco($horario)
                )
                ->count()
        );

        $this->assertSame(
            1,
            Agendamento::query()
                ->where('status', 'confirmado')
                ->where(
                    'data_hora',
                    $this->dataBanco($horario)
                )
                ->count()
        );
    }

    public function test_nao_permite_duplicar_consulta_confirmada(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'confirmado'
        );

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
                'veterinario_id',
            ]);

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_nao_permite_duplicar_consulta_pendente(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'pendente'
        );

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
                'veterinario_id',
            ]);

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_nao_permite_duplicar_consulta_concluida(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'concluido'
        );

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
                'veterinario_id',
            ]);

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_permite_remarcar_para_horario_cancelado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horarioAnterior = $dia->copy()
            ->setTime(8, 0)
            ->format('Y-m-d H:i:s');

        $horarioNovo = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $horarioAnterior,
            'confirmado'
        );

        $cancelado = $this->criarAgendamento(
            $vet,
            $pet,
            $horarioNovo,
            'cancelado'
        );

        $this->putJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $horarioNovo,
                'motivo_remarcacao' =>
                    'Reorganizacao da agenda.',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,

            'data_hora' =>
                $this->dataBanco($horarioNovo),

            'status' => 'confirmado',

            'horario_reservado' =>
                $this->dataBanco($horarioNovo),
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $cancelado->id,

            'data_hora' =>
                $this->dataBanco($horarioNovo),

            'status' => 'cancelado',
            'horario_reservado' => null,
        ]);

        $this->assertDatabaseHas(
            'agendamento_remarcacoes',
            [
                'agendamento_id' => $agendamento->id,

                'data_hora_anterior' =>
                    $this->dataBanco($horarioAnterior),

                'data_hora_nova' =>
                    $this->dataBanco($horarioNovo),
            ]
        );

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            1
        );
    }

    public function test_horario_cancelado_fora_do_expediente_continua_bloqueado(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(18, 0)
            ->format('Y-m-d H:i:s');

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'cancelado'
        );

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

        $this->assertDatabaseCount('agendamentos', 1);
    }

    public function test_banco_impede_duplicidade_mesmo_sem_validacao_da_api(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'confirmado'
        );

        // Confirma que o proprio banco impede
        // duplicidade, independentemente da API.
        $this->expectException(QueryException::class);

        $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'confirmado'
        );
    }

    public function test_cancelar_consulta_libera_horario_no_banco(): void
    {
        [$vet, $pet, $dia] = $this->prepararCenario();

        $horario = $dia->copy()
            ->setTime(9, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet,
            $horario,
            'confirmado'
        );

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'horario_reservado' =>
                $this->dataBanco($horario),
        ]);

        $agendamento->update([
            'status' => 'cancelado',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'cancelado',
            'horario_reservado' => null,
        ]);

        $this->postJson(
            '/api/agendamentos',
            $this->dadosAgendamento(
                $vet,
                $pet,
                $horario
            )
        )->assertCreated();

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,

            'data_hora' =>
                $this->dataBanco($horario),

            'status' => 'confirmado',

            'horario_reservado' =>
                $this->dataBanco($horario),
        ]);

        $this->assertDatabaseCount('agendamentos', 2);
    }
}

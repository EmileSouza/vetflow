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

class AgendamentoRemarcacaoTest extends TestCase
{
    use RefreshDatabase;

    private function dataLocal(
        int $dias,
        int $hora
    ): Carbon {
        return Carbon::now('America/Sao_Paulo')
            ->addDays($dias)
            ->setTime($hora, 0, 0);
    }

    private function dataBanco(Carbon $data): string
    {
        return $data->copy()
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');
    }

    private function dataFormulario(Carbon $data): string
    {
        return $data->format('Y-m-d\TH:i:s');
    }

    // CT-REM-001
    // Reagendar e preservar o historico.
    public function test_reagenda_consulta_e_registra_historico(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataAnterior = $this->dataLocal(7, 14);
        $dataNova = $this->dataLocal(8, 15);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco($dataAnterior),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $this->dataFormulario($dataNova),
                'motivo_remarcacao' => 'Solicitado pelo WhatsApp',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $this->dataBanco($dataNova),
            'status' => 'confirmado',
        ]);

        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' =>
                $this->dataBanco($dataAnterior),
            'data_hora_nova' =>
                $this->dataBanco($dataNova),
            'motivo' => 'Solicitado pelo WhatsApp',
        ]);
    }

    // CT-REM-002
    // Impedir conflito de horario.
    public function test_nao_permite_remarcacao_para_horario_ocupado(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = $this->dataLocal(7, 14);
        $horarioOcupado = $this->dataLocal(8, 15);

        $consultaFifi = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco($horarioOcupado),
            'status' => 'confirmado',
            'tipo' => 'Retorno',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$consultaFifi->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($horarioOcupado),

                'motivo_remarcacao' => 'Solicitação do tutor',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_hora']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consultaFifi->id,
            'data_hora' => $this->dataBanco($dataOriginal),
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-003
    // Impedir remarcacao de consultas encerradas.
    public function test_nao_remarca_consultas_finalizadas_ou_canceladas(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $statusBloqueados = [
            'cancelado',
            'concluido',
            'concluído',
        ];

        foreach ($statusBloqueados as $indice => $status) {
            $dataOriginal = $this->dataLocal(
                7 + $indice,
                14
            );

            $dataNova = $this->dataLocal(
                20 + $indice,
                15
            );

            $agendamento = Agendamento::create([
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' =>
                    $this->dataBanco($dataOriginal),
                'status' => $status,
                'tipo' => 'Consulta',
            ]);

            $this->patchJson(
                "/api/agendamentos/{$agendamento->id}",
                [
                    'data_hora' =>
                        $this->dataFormulario($dataNova),

                    'motivo_remarcacao' =>
                        'Solicitação do tutor',
                ]
            )
                ->assertStatus(422)
                ->assertJsonValidationErrors(['status']);

            $this->assertDatabaseHas('agendamentos', [
                'id' => $agendamento->id,
                'data_hora' =>
                    $this->dataBanco($dataOriginal),
                'status' => $status,
            ]);
        }

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-004
    // Nao permitir acesso a consulta de outro veterinario.
    public function test_nao_permite_remarcar_consulta_de_outro_veterinario(): void
    {
        [$vet] = $this->prepararCenario();

        $outroVet = Veterinario::create([
            'nome' => 'Dra. Beatriz',
            'email' => 'beatriz@vet.com',
            'password' => 'senha123',
            'crmv' => 'CRMV-456',
        ]);

        $outroVet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        $outroTutor = Tutor::create([
            'nome' => 'Maria',
            'cpf' => '222.222.222-22',
            'telefone' => '2222',
            'email' => 'maria@email.com',
            'endereco' => 'Rua Y',
        ]);

        $outroTutor->veterinario_id = $outroVet->id;
        $outroTutor->save();

        $outroPet = Pet::create([
            'nome' => 'Mel',
            'especie' => 'Gato',
            'tutor_id' => $outroTutor->id,
        ]);

        $dataOriginal = $this->dataLocal(7, 10);
        $dataNova = $this->dataLocal(8, 11);

        $agendamento = Agendamento::create([
            'veterinario_id' => $outroVet->id,
            'pet_id' => $outroPet->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        Sanctum::actingAs($vet);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($dataNova),

                'motivo_remarcacao' => 'Tentativa indevida',
            ]
        )->assertNotFound();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'veterinario_id' => $outroVet->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-005
    // Motivo e obrigatorio.
    public function test_exige_motivo_para_reagendar(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = $this->dataLocal(7, 14);
        $dataNova = $this->dataLocal(8, 14);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Tentativa sem motivo.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($dataNova),
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'motivo_remarcacao',
            ]);

        // Tentativa com motivo em branco.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($dataNova),

                'motivo_remarcacao' => '   ',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'motivo_remarcacao',
            ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-006
    // Impedir remarcacao para o mesmo instante.
    public function test_nao_registra_remarcacao_sem_alterar_horario(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = $this->dataLocal(7, 14);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Envia o mesmo instante em horario local
        // e em UTC, verificando ambas as representacoes.
        $formatos = [
            $this->dataFormulario($dataOriginal),

            $dataOriginal->copy()
                ->setTimezone('UTC')
                ->toIso8601String(),
        ];

        foreach ($formatos as $dataHora) {
            $this->patchJson(
                "/api/agendamentos/{$agendamento->id}",
                [
                    'data_hora' => $dataHora,
                    'motivo_remarcacao' => 'Sem mudança',
                ]
            )
                ->assertStatus(422)
                ->assertJsonValidationErrors([
                    'data_hora',
                ]);
        }

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-007
    // Preservar todas as alteracoes sucessivas.
    public function test_preserva_historico_de_multiplas_remarcacoes(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = $this->dataLocal(7, 14);
        $primeiraData = $this->dataLocal(8, 15);
        $segundaData = $this->dataLocal(9, 16);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' =>
                $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($primeiraData),

                'motivo_remarcacao' => 'Pedido pelo WhatsApp',
            ]
        )->assertOk();

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' =>
                    $this->dataFormulario($segundaData),

                'motivo_remarcacao' => 'Tutor pediu novo horario',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' =>
                $this->dataBanco($segundaData),
        ]);

        // Primeiro historico.
        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' =>
                $this->dataBanco($dataOriginal),
            'data_hora_nova' =>
                $this->dataBanco($primeiraData),
            'motivo' => 'Pedido pelo WhatsApp',
        ]);

        // Segundo historico.
        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' =>
                $this->dataBanco($primeiraData),
            'data_hora_nova' =>
                $this->dataBanco($segundaData),
            'motivo' => 'Tutor pediu novo horario',
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            2
        );
    }

    private function prepararCenario(): array
    {
        $vet = Veterinario::create([
            'nome' => 'Dr. Carlos',
            'email' => 'carlos@vet.com',
            'password' => 'senha123',
            'crmv' => 'CRMV-123',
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
            'email' => 'ana@email.com',
            'endereco' => 'Rua X',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Fifi',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($vet);

        return [$vet, $pet];
    }
}

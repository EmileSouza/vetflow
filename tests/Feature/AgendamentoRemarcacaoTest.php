<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendamentoRemarcacaoTest extends TestCase
{
    use RefreshDatabase;

    // CT-REM-001
    // Reagendar e preservar o historico.
    public function test_reagenda_consulta_e_registra_historico(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataAnterior = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $dataNova = now()
            ->addDays(8)
            ->setTime(15, 0, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataAnterior,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova,
                'motivo_remarcacao' => 'Solicitado pelo WhatsApp',
            ]
        )->assertOk();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $dataNova,
            'status' => 'confirmado',
        ]);

        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' => $dataAnterior,
            'data_hora_nova' => $dataNova,
            'motivo' => 'Solicitado pelo WhatsApp',
        ]);
    }

    // CT-REM-002
    // Impedir conflito de horario.
    public function test_nao_permite_remarcacao_para_horario_ocupado(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $horarioOcupado = now()
            ->addDays(8)
            ->setTime(15, 0, 0)
            ->format('Y-m-d H:i:s');

        $consultaFifi = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataOriginal,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $horarioOcupado,
            'status' => 'confirmado',
            'tipo' => 'Retorno',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$consultaFifi->id}",
            [
                'data_hora' => $horarioOcupado,
                'motivo_remarcacao' => 'Solicitação do tutor',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_hora']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $consultaFifi->id,
            'data_hora' => $dataOriginal,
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
            $dataOriginal = now()
                ->addDays(7 + $indice)
                ->setTime(14, 0, 0)
                ->format('Y-m-d H:i:s');

            $dataNova = now()
                ->addDays(20 + $indice)
                ->setTime(15, 0, 0)
                ->format('Y-m-d H:i:s');

            $agendamento = Agendamento::create([
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' => $dataOriginal,
                'status' => $status,
                'tipo' => 'Consulta',
            ]);

            $this->patchJson(
                "/api/agendamentos/{$agendamento->id}",
                [
                    'data_hora' => $dataNova,
                    'motivo_remarcacao' => 'Solicitação do tutor',
                ]
            )
                ->assertStatus(422)
                ->assertJsonValidationErrors(['status']);

            $this->assertDatabaseHas('agendamentos', [
                'id' => $agendamento->id,
                'data_hora' => $dataOriginal,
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

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(10, 0, 0)
            ->format('Y-m-d H:i:s');

        $dataNova = now()
            ->addDays(8)
            ->setTime(11, 0, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = Agendamento::create([
            'veterinario_id' => $outroVet->id,
            'pet_id' => $outroPet->id,
            'data_hora' => $dataOriginal,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Dr. Carlos esta autenticado.
        Sanctum::actingAs($vet);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova,
                'motivo_remarcacao' => 'Tentativa indevida',
            ]
        )->assertNotFound();

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'veterinario_id' => $outroVet->id,
            'data_hora' => $dataOriginal,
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

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $dataNova = now()
            ->addDays(8)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataOriginal,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Tentativa sem informar o motivo.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova,
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo_remarcacao']);

        // Tentativa com motivo em branco.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova,
                'motivo_remarcacao' => '   ',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['motivo_remarcacao']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $dataOriginal,
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            0
        );
    }

    // CT-REM-006
    // Impedir remarcacao para a mesma data e hora.
    public function test_nao_registra_remarcacao_sem_alterar_horario(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataOriginal,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataOriginal,
                'motivo_remarcacao' => 'Sem mudança',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['data_hora']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $dataOriginal,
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

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $primeiraData = now()
            ->addDays(8)
            ->setTime(15, 0, 0)
            ->format('Y-m-d H:i:s');

        $segundaData = now()
            ->addDays(9)
            ->setTime(16, 0, 0)
            ->format('Y-m-d H:i:s');

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataOriginal,
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Primeira remarcacao.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $primeiraData,
                'motivo_remarcacao' => 'Pedido pelo WhatsApp',
            ]
        )->assertOk();

        // Segunda remarcacao.
        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $segundaData,
                'motivo_remarcacao' => 'Tutor pediu novo horario',
            ]
        )->assertOk();

        // A consulta deve ficar na data mais recente.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'data_hora' => $segundaData,
        ]);

        // Primeiro historico.
        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' => $dataOriginal,
            'data_hora_nova' => $primeiraData,
            'motivo' => 'Pedido pelo WhatsApp',
        ]);

        // Segundo historico.
        $this->assertDatabaseHas('agendamento_remarcacoes', [
            'agendamento_id' => $agendamento->id,
            'veterinario_id' => $vet->id,
            'data_hora_anterior' => $primeiraData,
            'data_hora_nova' => $segundaData,
            'motivo' => 'Tutor pediu novo horario',
        ]);

        $this->assertDatabaseCount(
            'agendamento_remarcacoes',
            2
        );
    }

    // Cenario compartilhado pelos testes.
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

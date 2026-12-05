<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AtendimentoProntuarioTest extends TestCase
{
    use RefreshDatabase;

    // CT-ATD-001
    // Criar rascunho sem concluir a Agenda.
    public function test_cria_rascunho_sem_concluir_agendamento(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $resposta = $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $pet->id,
                'agendamento_id' => $agendamento->id,
                'motivo' => 'Consulta de rotina',
            ]
        )
            ->assertCreated()
            ->assertJsonPath('status', 'rascunho')
            ->assertJsonPath(
                'agendamento_id',
                $agendamento->id
            );

        $prontuarioId = $resposta->json('id');

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
        ]);

        // Consulta o mesmo prontuario pela Agenda.
        $this->getJson(
            "/api/agendamentos/{$agendamento->id}/prontuario"
        )
            ->assertOk()
            ->assertJsonPath(
                'data.id',
                $prontuarioId
            )
            ->assertJsonPath(
                'data.status',
                'rascunho'
            );
    }

    // CT-ATD-002
    // Atualizar rascunho sem concluir o agendamento.
    public function test_atualiza_rascunho_sem_alterar_agenda(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $prontuarioId = $this->criarRascunho(
            $pet,
            $agendamento
        );

        $this->patchJson(
            "/api/prontuarios/{$prontuarioId}/rascunho",
            [
                'observacoes' => 'Paciente ativo e alerta.',
                'peso_kg' => 24.50,
                'temperatura_c' => 38.5,
            ]
        )
            ->assertOk()
            ->assertJsonPath(
                'status',
                'rascunho'
            );

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'observacoes' => 'Paciente ativo e alerta.',
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
        ]);
    }

    // CT-ATD-003
    // Finalizar prontuario e Agenda na mesma operacao.
    public function test_finaliza_prontuario_e_conclui_agendamento(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $prontuarioId = $this->criarRascunho(
            $pet,
            $agendamento
        );

        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )
            ->assertOk()
            ->assertJsonPath(
                'status',
                'finalizado'
            );

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'agendamento_id' => $agendamento->id,
            'status' => 'finalizado',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'concluido',
        ]);

        $this->assertDatabaseCount('prontuarios', 1);
    }

    // CT-ATD-004
    // Impedir vinculo entre pet e consulta diferentes.
    public function test_nao_vincula_prontuario_ao_pet_errado(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        $outroPet = Pet::create([
            'nome' => 'Mel',
            'especie' => 'Gato',
            'tutor_id' => $pet->tutor_id,
        ]);

        Sanctum::actingAs($vet);

        $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $outroPet->id,
                'agendamento_id' => $agendamento->id,
                'motivo' => 'Consulta de rotina',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'agendamento_id',
            ]);

        $this->assertDatabaseCount('prontuarios', 0);
    }

    // CT-ATD-005
    // Outro veterinario nao acessa o prontuario.
    public function test_impede_acesso_de_outro_veterinario(): void
    {
        [$vetDono, $pet, $agendamento] = $this->prepararCenario(1);

        [$outroVet] = $this->prepararCenario(2);

        Sanctum::actingAs($vetDono);

        $prontuarioId = $this->criarRascunho(
            $pet,
            $agendamento
        );

        Sanctum::actingAs($outroVet);

        $this->getJson(
            "/api/agendamentos/{$agendamento->id}/prontuario"
        )->assertNotFound();

        $this->patchJson(
            "/api/prontuarios/{$prontuarioId}/rascunho",
            [
                'motivo' => 'Tentativa indevida',
            ]
        )->assertNotFound();

        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )->assertNotFound();

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'status' => 'rascunho',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
        ]);
    }

    // CT-ATD-006
    // Evitar dois prontuarios no mesmo agendamento.
    public function test_nao_permite_rascunho_duplicado(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $this->criarRascunho(
            $pet,
            $agendamento
        );

        $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $pet->id,
                'agendamento_id' => $agendamento->id,
                'motivo' => 'Segundo prontuário',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'agendamento_id',
            ]);

        $this->assertDatabaseCount('prontuarios', 1);
    }

    // CT-ATD-007
    // Atendimento sem agendamento nao muda Agenda.
    public function test_finaliza_atendimento_sem_agendamento(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $resposta = $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $pet->id,
                'motivo' => 'Atendimento de emergência',
            ]
        )
            ->assertCreated()
            ->assertJsonPath('status', 'rascunho');

        $prontuarioId = $resposta->json('id');

        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )
            ->assertOk()
            ->assertJsonPath('status', 'finalizado');

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuarioId,
            'agendamento_id' => null,
            'status' => 'finalizado',
        ]);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
        ]);
    }

    // CT-ATD-008
    // Nao finalizar o mesmo atendimento duas vezes.
    public function test_nao_finaliza_duas_vezes(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario(1);

        Sanctum::actingAs($vet);

        $prontuarioId = $this->criarRascunho(
            $pet,
            $agendamento
        );

        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )->assertOk();

        $this->postJson(
            "/api/prontuarios/{$prontuarioId}/finalizar"
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        // Nao permitir edicao depois da finalizacao.
        $this->patchJson(
            "/api/prontuarios/{$prontuarioId}/rascunho",
            [
                'motivo' => 'Alteração indevida',
            ]
        )
            ->assertStatus(422)
            ->assertJsonValidationErrors(['status']);

        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'concluido',
        ]);
    }

    /**
     * Cria um rascunho pela API e retorna seu ID.
     */
    private function criarRascunho(
        Pet $pet,
        Agendamento $agendamento
    ): int {
        $resposta = $this->postJson(
            '/api/prontuarios/rascunhos',
            [
                'pet_id' => $pet->id,
                'agendamento_id' => $agendamento->id,
                'motivo' => 'Consulta de rotina',
            ]
        )->assertCreated();

        return (int) $resposta->json('id');
    }

    /**
     * Dados isolados para os testes.
     */
    private function prepararCenario(int $numero): array
    {
        $vet = Veterinario::create([
            'nome' => "Dr. Teste {$numero}",
            'email' => "vet{$numero}@example.test",
            'password' => 'senha123',
            'crmv' => "CRMV-ATD-{$numero}",
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        $tutor = Tutor::create([
            'nome' => "Tutora {$numero}",
            'cpf' => "000.000.000-0{$numero}",
            'telefone' => '11999999999',
            'email' => "tutora{$numero}@example.test",
            'endereco' => 'Rua de Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => "Pet {$numero}",
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => now()
                ->addDays(7 + $numero)
                ->setTime(14, 0, 0)
                ->format('Y-m-d H:i:s'),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        return [$vet, $pet, $agendamento];
    }
}

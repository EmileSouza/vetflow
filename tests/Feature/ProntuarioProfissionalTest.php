<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProntuarioProfissionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_nao_acessa_prontuarios(): void
    {
        $this->getJson('/api/prontuarios')
            ->assertUnauthorized();

        $this->postJson('/api/prontuarios', [])
            ->assertUnauthorized();
    }

    public function test_prontuario_sem_consultas_exibe_lista_vazia(): void
    {
        $lucas = $this->criarVeterinario(1);

        Sanctum::actingAs($lucas);

        $this->getJson('/api/prontuarios')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_veterinario_registra_e_consulta_prontuario_real(): void
    {
        $lucas = $this->criarVeterinario(1);
        $pet = $this->criarPet($lucas, 1);

        Sanctum::actingAs($lucas);

        $response = $this->postJson('/api/prontuarios', [
            'pet_id' => $pet->id,
            'motivo' => 'Consulta de rotina',
            'observacoes' => 'Animal ativo e hidratado.',
            'peso_kg' => 5.4,
            'temperatura_c' => 38.6,
            'prescricao' => 'Orientações de hidratação.',
        ]);

        $response->assertCreated()
            ->assertJsonPath(
                'motivo',
                'Consulta de rotina'
            )
            ->assertJsonPath(
                'pet.nome',
                $pet->nome
            );

        $id = $response->json('id');

        $this->assertDatabaseHas('prontuarios', [
            'id' => $id,
            'pet_id' => $pet->id,
            'veterinario_id' => $lucas->id,
        ]);

        $this->getJson("/api/prontuarios/{$id}")
            ->assertOk()
            ->assertJsonPath(
                'observacoes',
                'Animal ativo e hidratado.'
            );

        $this->getJson('/api/prontuarios')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_lucas_nao_ve_prontuario_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        $petCamila = $this->criarPet($camila, 2);

        Sanctum::actingAs($camila);

        $response = $this->postJson('/api/prontuarios', [
            'pet_id' => $petCamila->id,
            'motivo' => 'Consulta particular da Camila',
        ]);

        $response->assertCreated();

        $id = $response->json('id');

        Sanctum::actingAs($lucas);

        $this->getJson("/api/prontuarios/{$id}")
            ->assertNotFound();

        $this->getJson('/api/prontuarios')
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    public function test_lucas_nao_registra_consulta_para_pet_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        $petCamila = $this->criarPet($camila, 2);

        Sanctum::actingAs($lucas);

        $this->postJson('/api/prontuarios', [
            'pet_id' => $petCamila->id,
            'motivo' => 'Consulta indevida',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pet_id']);

        $this->assertDatabaseCount('prontuarios', 0);
    }

    public function test_dados_clinicos_invalidos_sao_recusados(): void
    {
        $lucas = $this->criarVeterinario(1);
        $pet = $this->criarPet($lucas, 1);

        Sanctum::actingAs($lucas);

        $this->postJson('/api/prontuarios', [
            'pet_id' => $pet->id,
            'motivo' => 'Consulta',
            'peso_kg' => -10,
            'temperatura_c' => 80,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'peso_kg',
                'temperatura_c',
            ]);
    }

    public function test_pet_com_prontuario_nao_pode_ser_excluido(): void
    {
    $lucas = $this->criarVeterinario(11);
    $pet = $this->criarPet($lucas, 11);

    Sanctum::actingAs($lucas);

    // Registrar um atendimento clinico real.
    $resposta = $this->postJson('/api/prontuarios', [
        'pet_id' => $pet->id,
        'motivo' => 'Consulta de rotina',
    ]);

    $resposta->assertCreated();

    $prontuarioId = $resposta->json('id');

    // Tentar excluir o pet com historico clinico.
    $this->deleteJson("/api/pets/{$pet->id}")
        ->assertStatus(409)
        ->assertJsonStructure(['message']);

    // Garantir que nada foi perdido.
    $this->assertDatabaseHas('pets', [
        'id' => $pet->id,
    ]);

    $this->assertDatabaseHas('prontuarios', [
        'id' => $prontuarioId,
        'pet_id' => $pet->id,
    ]);
   }

    private function criarVeterinario(int $numero): Veterinario
    {
        $vet = Veterinario::create([
            'nome' => "Veterinario Prontuario {$numero}",
            'email' => "prontuario.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-PRONT-{$numero}",
        ]);

        $vet->forceFill([
            'ativo' => true,
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'email_verified_at' => now(),
        ])->save();

        return $vet;
    }

    private function criarPet(
        Veterinario $vet,
        int $numero
    ): Pet {
        $tutor = Tutor::create([
            'nome' => "Tutor Prontuario {$numero}",
            'cpf' => sprintf(
                '000.000.%03d-%02d',
                $numero,
                $numero
            ),
            'telefone' => '(31) 99999-9999',
            'email' => "tutor.prontuario.{$numero}@example.test",
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        return Pet::create([
            'nome' => "Pet Prontuario {$numero}",
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);
    }
}

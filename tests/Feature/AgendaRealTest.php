<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendaRealTest extends TestCase
{
    use RefreshDatabase;

    public function test_agendamento_salva_tipo_observacao_e_aparece_na_listagem(): void
    {
        $vet = Veterinario::create([
            'nome' => 'Veterinario Agenda Teste',
            'email' => 'agenda.teste@example.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'TESTE-AGENDA-001',
        ]);

        $vet->forceFill([
            'ativo' => true,
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'email_verified_at' => now(),
        ])->save();

        $tutor = Tutor::create([
            'nome' => 'Tutor Agenda Teste',
            'cpf' => '529.982.247-25',
            'telefone' => '(31) 99999-9999',
            'email' => 'tutor.agenda@example.test',
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Fifi Teste',
            'especie' => 'Gato',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($vet);

        $response = $this->postJson('/api/agendamentos', [
            'pet_id' => $pet->id,
            'data_hora' => now()
                ->addDays(5)
                ->setTime(14, 30)
                ->format('Y-m-d H:i:s'),
            'tipo' => 'Vacinação',
            'status' => 'pendente',
            'observacao' => 'Aplicação de reforço.',
        ]);

        $response->assertCreated()
            ->assertJsonPath('tipo', 'Vacinação')
            ->assertJsonPath(
                'observacao',
                'Aplicação de reforço.'
            );

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'tipo' => 'Vacinação',
            'observacao' => 'Aplicação de reforço.',
        ]);

        $this->getJson('/api/agendamentos')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath(
                'data.0.pet.nome',
                'Fifi Teste'
            )
            ->assertJsonPath(
                'data.0.tipo',
                'Vacinação'
            );
    }
}

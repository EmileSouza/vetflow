<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pode_criar_um_agendamento_com_sucesso()
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataHora = now()
            ->addDays(7)
            ->setTime(14, 0)
            ->format('Y-m-d H:i:s');

        $response = $this->postJson('/api/agendamentos', [
            'data_hora' => $dataHora,
            'veterinario_id' => $vet->id,
            'status' => 'pendente',
            'pet_id' => $pet->id,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
        ]);
    }

    public function test_nao_deve_permitir_agendamento_conflitante()
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataHora = now()
            ->addDays(7)
            ->setTime(14, 0)
            ->format('Y-m-d H:i:s');

        $dados = [
            'data_hora' => $dataHora,
            'veterinario_id' => $vet->id,
            'status' => 'pendente',
            'pet_id' => $pet->id,
        ];

        // Primeiro agendamento permitido.
        $this->postJson('/api/agendamentos', $dados)
            ->assertStatus(201);

        // Segundo agendamento no mesmo horário
        // para o mesmo veterinário deve falhar.
        $this->postJson('/api/agendamentos', $dados)
            ->assertStatus(422)
            ->assertJsonValidationErrors([
                'veterinario_id',
            ]);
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

        // O tutor pertence ao veterinário do teste.
        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($vet);

        return [$vet, $pet];
    }
}

<?php

namespace Tests\Feature;

use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DisponibilidadeTest extends TestCase
{
    use RefreshDatabase;

    private function autenticarVeterinario(
        string $email = 'vet@teste.com'
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => 'Veterinario Teste',
            'email' => $email,
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-' . uniqid(),
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        Sanctum::actingAs($vet);

        return $vet;
    }

    public function test_exige_autenticacao(): void
    {
        $this->getJson('/api/disponibilidade')
            ->assertUnauthorized();
    }

    public function test_pode_consultar_disponibilidade(): void
    {
        $this->autenticarVeterinario();

        $this->getJson('/api/disponibilidade')
            ->assertOk()
            ->assertJsonPath(
                'duracao_consulta_minutos',
                30
            )
            ->assertJsonCount(0, 'horarios');
    }

    public function test_pode_salvar_horarios_semanais(): void
    {
        $vet = $this->autenticarVeterinario();

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 45,
            'horarios' => [
                [
                    'dia_semana' => 1,
                    'hora_inicio' => '08:00',
                    'hora_fim' => '12:00',
                ],
                [
                    'dia_semana' => 1,
                    'hora_inicio' => '13:00',
                    'hora_fim' => '17:00',
                ],
            ],
        ])
            ->assertOk()
            ->assertJsonPath(
                'duracao_consulta_minutos',
                45
            )
            ->assertJsonCount(2, 'horarios');

        $this->assertDatabaseHas('veterinario_horarios', [
            'veterinario_id' => $vet->id,
            'dia_semana' => 1,
        ]);
    }

    public function test_rejeita_periodos_sobrepostos(): void
    {
        $this->autenticarVeterinario();

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,
            'horarios' => [
                [
                    'dia_semana' => 1,
                    'hora_inicio' => '08:00',
                    'hora_fim' => '12:00',
                ],
                [
                    'dia_semana' => 1,
                    'hora_inicio' => '11:00',
                    'hora_fim' => '15:00',
                ],
            ],
        ])->assertUnprocessable();

        $this->assertDatabaseCount(
            'veterinario_horarios',
            0
        );
    }

    public function test_rejeita_horario_invertido(): void
    {
        $this->autenticarVeterinario();

        $this->putJson('/api/disponibilidade/horarios', [
            'duracao_consulta_minutos' => 30,
            'horarios' => [
                [
                    'dia_semana' => 2,
                    'hora_inicio' => '17:00',
                    'hora_fim' => '08:00',
                ],
            ],
        ])->assertUnprocessable();
    }

    public function test_nao_retorna_horarios_de_outro_veterinario(): void
    {
        $primeiro = $this->autenticarVeterinario();

        $primeiro->horariosDisponiveis()->create([
            'dia_semana' => 1,
            'hora_inicio' => '08:00',
            'hora_fim' => '12:00',
        ]);

        $this->autenticarVeterinario(
            'outro-veterinario@teste.com'
        );

        $this->getJson('/api/disponibilidade')
            ->assertOk()
            ->assertJsonCount(0, 'horarios');

        $this->assertDatabaseCount(
            'veterinario_horarios',
            1
        );
    }
}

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

class BloqueioDisponibilidadeTest extends TestCase
{
    use RefreshDatabase;

    private function autenticar(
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

    // Gera uma data futura no horario brasileiro.
    private function dataFutura(): string
    {
        return Carbon::now('America/Sao_Paulo')
            ->addDays(10)
            ->format('Y-m-d');
    }

    // Converte os registros preparados diretamente
    // no banco para UTC.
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

    public function test_exige_autenticacao(): void
    {
        $this->getJson('/api/disponibilidade/bloqueios')
            ->assertUnauthorized();
    }

    public function test_cria_e_lista_bloqueio(): void
    {
        $vet = $this->autenticar();

        $dia = $this->dataFutura();

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => "$dia 09:00",
            'fim_em' => "$dia 11:00",
            'motivo' => 'Compromisso pessoal',
        ])
            ->assertCreated()
            ->assertJsonPath(
                'bloqueio.motivo',
                'Compromisso pessoal'
            )
            ->assertJsonPath(
                'bloqueio.inicio_em',
                "$dia 09:00"
            )
            ->assertJsonPath(
                'bloqueio.fim_em',
                "$dia 11:00"
            );

        // Confirma que o banco armazenou em UTC.
        $this->assertDatabaseHas('veterinario_bloqueios', [
            'veterinario_id' => $vet->id,
            'inicio_em' => $this->dataBanco(
                "$dia 09:00:00"
            ),
            'fim_em' => $this->dataBanco(
                "$dia 11:00:00"
            ),
            'motivo' => 'Compromisso pessoal',
        ]);

        // A listagem deve retornar o horario local.
        $this->getJson('/api/disponibilidade/bloqueios')
            ->assertOk()
            ->assertJsonCount(1, 'bloqueios')
            ->assertJsonPath(
                'bloqueios.0.inicio_em',
                "$dia 09:00"
            )
            ->assertJsonPath(
                'bloqueios.0.fim_em',
                "$dia 11:00"
            );

        $this->assertDatabaseCount(
            'veterinario_bloqueios',
            1
        );
    }

    public function test_rejeita_bloqueios_sobrepostos(): void
    {
        $this->autenticar();

        $dia = $this->dataFutura();

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => "$dia 09:00",
            'fim_em' => "$dia 11:00",
        ])->assertCreated();

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => "$dia 10:00",
            'fim_em' => "$dia 12:00",
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'inicio_em',
            ]);

        $this->assertDatabaseCount(
            'veterinario_bloqueios',
            1
        );
    }

    public function test_rejeita_periodo_invertido(): void
    {
        $this->autenticar();

        $dia = $this->dataFutura();

        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => "$dia 15:00",
            'fim_em' => "$dia 08:00",
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'fim_em',
            ]);
    }

    public function test_nao_exclui_bloqueio_de_outro_veterinario(): void
    {
        $primeiro = $this->autenticar();

        $dia = $this->dataFutura();

        $bloqueio = $primeiro->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                "$dia 09:00:00"
            ),
            'fim_em' => $this->dataBanco(
                "$dia 11:00:00"
            ),
        ]);

        $this->autenticar('outro@teste.com');

        $this->deleteJson(
            "/api/disponibilidade/bloqueios/{$bloqueio->id}"
        )->assertNotFound();

        $this->assertDatabaseHas(
            'veterinario_bloqueios',
            [
                'id' => $bloqueio->id,
                'veterinario_id' => $primeiro->id,
            ]
        );
    }

    public function test_veterinario_pode_excluir_proprio_bloqueio(): void
    {
        $vet = $this->autenticar();

        $dia = $this->dataFutura();

        $bloqueio = $vet->bloqueios()->create([
            'inicio_em' => $this->dataBanco(
                "$dia 09:00:00"
            ),
            'fim_em' => $this->dataBanco(
                "$dia 11:00:00"
            ),
        ]);

        $this->deleteJson(
            "/api/disponibilidade/bloqueios/{$bloqueio->id}"
        )->assertNoContent();

        $this->assertDatabaseCount(
            'veterinario_bloqueios',
            0
        );
    }

    public function test_rejeita_bloqueio_com_consulta_existente(): void
    {
        $vet = $this->autenticar();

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
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        $dia = $this->dataFutura();

        // Consulta as 09:30 no horario brasileiro.
        // O registro precisa ser armazenado em UTC.
        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco(
                "$dia 09:30:00"
            ),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        // Tenta bloquear o periodo que contem a consulta.
        $this->postJson('/api/disponibilidade/bloqueios', [
            'inicio_em' => "$dia 09:00",
            'fim_em' => "$dia 11:00",
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'inicio_em',
            ]);

        $this->assertDatabaseCount(
            'veterinario_bloqueios',
            0
        );

        // Confirma que a consulta foi preservada.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
            'data_hora' => $this->dataBanco(
                "$dia 09:30:00"
            ),
        ]);
    }
}

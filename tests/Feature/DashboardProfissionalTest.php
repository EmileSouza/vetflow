<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardProfissionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_sem_agendamentos_mostra_zeros(): void
    {
        $vet = $this->criarVeterinario(1);

        $this->autenticar($vet);

        $this->getJson('/api/dashboard-profissional')
            ->assertOk()
            ->assertJsonPath('data.pets_com_agendamentos', 0)
            ->assertJsonPath('data.agendamentos_total', 0)
            ->assertJsonPath('data.atendimentos_hoje', 0)
            ->assertJsonCount(
                0,
                'data.proximos_agendamentos'
            );
    }

    public function test_dashboard_mostra_somente_dados_do_veterinario_autenticado(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        $petLucas1 = $this->criarPet(1, $lucas);
        $petLucas2 = $this->criarPet(2, $lucas);
        $petCamila = $this->criarPet(3, $camila);

        $this->agendar(
            $lucas,
            $petLucas1,
            now()->addDays(2)->setTime(10, 0),
            'confirmado'
        );

        $this->agendar(
            $lucas,
            $petLucas2,
            today()->setTime(9, 0),
            'concluído'
        );

        $this->agendar(
            $camila,
            $petCamila,
            now()->addDays(3)->setTime(15, 0),
            'confirmado'
        );

        $this->autenticar($lucas);

        $this->getJson('/api/dashboard-profissional')
            ->assertOk()
            ->assertJsonPath('data.pets_com_agendamentos', 2)
            ->assertJsonPath('data.agendamentos_total', 2)
            ->assertJsonPath('data.atendimentos_hoje', 1)
            ->assertJsonCount(
                1,
                'data.proximos_agendamentos'
            )
            ->assertJsonPath(
                'data.proximos_agendamentos.0.pet_nome',
                $petLucas1->nome
            )
            ->assertJsonMissing([
                'pet_nome' => $petCamila->nome,
            ]);
    }

    public function test_proximos_atendimentos_sao_ordenados_e_filtrados(): void
    {
        $vet = $this->criarVeterinario(1);

        $pet1 = $this->criarPet(1, $vet);
        $pet2 = $this->criarPet(2, $vet);
        $pet3 = $this->criarPet(3, $vet);
        $pet4 = $this->criarPet(4, $vet);

        $this->agendar(
            $vet,
            $pet2,
            now()->addDays(3)->setTime(11, 0),
            'pendente'
        );

        $this->agendar(
            $vet,
            $pet1,
            now()->addDay()->setTime(10, 0),
            'confirmado'
        );

        $this->agendar(
            $vet,
            $pet3,
            now()->addDays(4)->setTime(12, 0),
            'cancelado'
        );

        $this->agendar(
            $vet,
            $pet4,
            now()->subDay()->setTime(8, 0),
            'confirmado'
        );

        $this->autenticar($vet);

        $this->getJson('/api/dashboard-profissional')
            ->assertOk()
            ->assertJsonCount(
                2,
                'data.proximos_agendamentos'
            )
            ->assertJsonPath(
                'data.proximos_agendamentos.0.pet_nome',
                $pet1->nome
            )
            ->assertJsonPath(
                'data.proximos_agendamentos.1.pet_nome',
                $pet2->nome
            );
    }

    public function test_visitante_nao_acessa_dashboard_profissional(): void
    {
        $this->getJson('/api/dashboard-profissional')
            ->assertUnauthorized();
    }

    public function test_email_nao_confirmado_bloqueia_dashboard_profissional(): void
    {
        $vet = $this->criarVeterinario(1);

        $vet->email_verified_at = null;
        $vet->save();

        $this->autenticar($vet);

        $this->getJson('/api/dashboard-profissional')
            ->assertForbidden()
            ->assertJsonPath(
                'code',
                'EMAIL_NAO_VERIFICADO'
            );
    }

    private function criarVeterinario(int $numero): Veterinario
    {
        $vet = Veterinario::create([
            'nome' => "Veterinario Teste {$numero}",
            'email' => "vet.dashboard.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-DASH-{$numero}",
            'cidade' => 'Ibirite',
            'uf' => 'MG',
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
        int $numero,
        Veterinario $vet
    ): Pet {
        $tutor = Tutor::create([
            'nome' => "Tutor Teste {$numero}",
            'cpf' => sprintf(
                '000.000.%03d-%02d',
                $numero,
                $numero
            ),
            'telefone' => '(31) 99999-9999',
            'email' => "tutor.dashboard.{$numero}@example.test",
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        return Pet::create([
            'nome' => "Pet Teste {$numero}",
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);
    }

    private function agendar(
        Veterinario $vet,
        Pet $pet,
        $dataHora,
        string $status
    ): Agendamento {
        return Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataHora->format('Y-m-d H:i:s'),
            'status' => $status,
        ]);
    }

    private function autenticar(Veterinario $vet): void
    {
        $token = $vet
            ->createToken('teste-dashboard-profissional')
            ->plainTextToken;

        $this->withToken($token);
    }
}

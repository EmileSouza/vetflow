<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AgendamentoHistoricoTest extends TestCase
{
    use RefreshDatabase;

    // CT-HIST-001: histórico na ordem mais recente.
    public function test_visualiza_remarcacoes_em_ordem_recente(): void
    {
        [$vet, $pet] = $this->criarVeterinarioEPet(1);

        Sanctum::actingAs($vet);

        $dataOriginal = now()
            ->addDays(7)
            ->setTime(14, 0, 0)
            ->format('Y-m-d H:i:s');

        $data1 = now()
            ->addDays(8)
            ->setTime(15, 0, 0)
            ->format('Y-m-d H:i:s');

        $data2 = now()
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

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $data1,
                'motivo_remarcacao' => 'Primeira alteração',
            ]
        )->assertOk();

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $data2,
                'motivo_remarcacao' => 'Segunda alteração',
            ]
        )->assertOk();

        $this->getJson(
            "/api/agendamentos/{$agendamento->id}/remarcacoes"
        )
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath(
                'data.0.motivo',
                'Segunda alteração'
            )
            ->assertJsonPath(
                'data.0.data_hora_anterior',
                $data1
            )
            ->assertJsonPath(
                'data.0.data_hora_nova',
                $data2
            )
            ->assertJsonPath(
                'data.0.veterinario_nome',
                $vet->nome
            )
            ->assertJsonPath(
                'data.1.motivo',
                'Primeira alteração'
            );
    }

    // CT-HIST-002: consulta ainda não remarcada.
    public function test_consulta_sem_historico_retorna_lista_vazia(): void
    {
        [$vet, $pet] = $this->criarVeterinarioEPet(1);

        Sanctum::actingAs($vet);

        $agendamento = $this->criarAgendamento(
            $vet,
            $pet
        );

        $this->getJson(
            "/api/agendamentos/{$agendamento->id}/remarcacoes"
        )
            ->assertOk()
            ->assertJsonCount(0, 'data');
    }

    // CT-HIST-003: segurança entre veterinários.
    public function test_outro_veterinario_nao_pode_ler_historico(): void
    {
        [$vetDono, $pet] = $this->criarVeterinarioEPet(1);

        [$vetIntruso] = $this->criarVeterinarioEPet(2);

        $agendamento = $this->criarAgendamento(
            $vetDono,
            $pet
        );

        // O veterinário dono cria uma remarcação.
        Sanctum::actingAs($vetDono);

        $dataNova = now()
            ->addDays(9)
            ->setTime(16, 0, 0)
            ->format('Y-m-d H:i:s');

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova,
                'motivo_remarcacao' => 'Pedido da tutora',
            ]
        )->assertOk();

        // Outro veterinário tenta visualizar.
        Sanctum::actingAs($vetIntruso);

        $this->getJson(
            "/api/agendamentos/{$agendamento->id}/remarcacoes"
        )->assertNotFound();
    }

    private function criarAgendamento(
        Veterinario $vet,
        Pet $pet
    ): Agendamento {
        return Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => now()
                ->addDays(7)
                ->setTime(14, 0, 0)
                ->format('Y-m-d H:i:s'),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);
    }

    private function criarVeterinarioEPet(int $numero): array
    {
        $vet = Veterinario::create([
            'nome' => "Doutor Teste {$numero}",
            'email' => "vet{$numero}@example.test",
            'password' => 'senha123',
            'crmv' => "CRMV-HIST-{$numero}",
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

        return [$vet, $pet];
    }
}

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

class AgendamentoHistoricoTest extends TestCase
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

    private function dataApi(Carbon $data): string
    {
        return $data->copy()
            ->setTimezone('UTC')
            ->toIso8601String();
    }

    // CT-HIST-001: historico na ordem mais recente.
    public function test_visualiza_remarcacoes_em_ordem_recente(): void
    {
        [$vet, $pet] = $this->criarVeterinarioEPet(1);

        Sanctum::actingAs($vet);

        $dataOriginal = $this->dataLocal(7, 14);
        $data1 = $this->dataLocal(8, 15);
        $data2 = $this->dataLocal(9, 16);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $this->dataBanco($dataOriginal),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $data1->format('Y-m-d\TH:i:s'),
                'motivo_remarcacao' => 'Primeira alteração',
            ]
        )->assertOk();

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $data2->format('Y-m-d\TH:i:s'),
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
                $this->dataApi($data1)
            )
            ->assertJsonPath(
                'data.0.data_hora_nova',
                $this->dataApi($data2)
            )
            ->assertJsonPath(
                'data.0.veterinario_nome',
                $vet->nome
            )
            ->assertJsonPath(
                'data.1.motivo',
                'Primeira alteração'
            )
            ->assertJsonPath(
                'data.1.data_hora_anterior',
                $this->dataApi($dataOriginal)
            )
            ->assertJsonPath(
                'data.1.data_hora_nova',
                $this->dataApi($data1)
            );
    }

    // CT-HIST-002: consulta ainda nao remarcada.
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

    // CT-HIST-003: seguranca entre veterinarios.
    public function test_outro_veterinario_nao_pode_ler_historico(): void
    {
        [$vetDono, $pet] = $this->criarVeterinarioEPet(1);

        [$vetIntruso] = $this->criarVeterinarioEPet(2);

        $agendamento = $this->criarAgendamento(
            $vetDono,
            $pet
        );

        Sanctum::actingAs($vetDono);

        $dataNova = $this->dataLocal(9, 16);

        $this->patchJson(
            "/api/agendamentos/{$agendamento->id}",
            [
                'data_hora' => $dataNova->format('Y-m-d\TH:i:s'),
                'motivo_remarcacao' => 'Pedido da tutora',
            ]
        )->assertOk();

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
            'data_hora' => $this->dataBanco(
                $this->dataLocal(7, 14)
            ),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);
    }

    private function criarVeterinarioEPet(
        int $numero
    ): array {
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

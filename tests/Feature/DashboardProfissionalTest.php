<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Carbon\Carbon;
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
            ->assertJsonCount(0, 'data.proximos_agendamentos');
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
            Carbon::now('America/Sao_Paulo')
                ->addDays(2)
                ->setTime(10, 0),
            'confirmado'
        );

        $this->agendar(
            $lucas,
            $petLucas2,
            Carbon::today('America/Sao_Paulo')
                ->setTime(9, 0),
            'concluído'
        );

        $this->agendar(
            $camila,
            $petCamila,
            Carbon::now('America/Sao_Paulo')
                ->addDays(3)
                ->setTime(15, 0),
            'confirmado'
        );

        $this->autenticar($lucas);

        $this->getJson('/api/dashboard-profissional')
            ->assertOk()
            ->assertJsonPath('data.pets_com_agendamentos', 2)
            ->assertJsonPath('data.agendamentos_total', 2)
            ->assertJsonPath('data.atendimentos_hoje', 1)
            ->assertJsonCount(1, 'data.proximos_agendamentos')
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

        $agora = Carbon::now('America/Sao_Paulo');

        $this->agendar(
            $vet,
            $pet2,
            $agora->copy()->addDays(3)->setTime(11, 0),
            'pendente'
        );

        $this->agendar(
            $vet,
            $pet1,
            $agora->copy()->addDay()->setTime(10, 0),
            'confirmado'
        );

        $this->agendar(
            $vet,
            $pet3,
            $agora->copy()->addDays(4)->setTime(12, 0),
            'cancelado'
        );

        $this->agendar(
            $vet,
            $pet4,
            $agora->copy()->subDay()->setTime(8, 0),
            'confirmado'
        );

        $this->autenticar($vet);

        $this->getJson('/api/dashboard-profissional')
            ->assertOk()
            ->assertJsonCount(2, 'data.proximos_agendamentos')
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

    // CT-FUSO-006 - NOVO
    // Dashboard deve considerar o dia brasileiro,
    // mesmo quando UTC ja estiver no dia seguinte.
    public function test_dashboard_considera_dia_brasileiro_apos_as_21_horas(): void
    {
        $this->travelTo(
            Carbon::parse('2026-12-11 01:30:00', 'UTC')
        );

        try {
            $vet = $this->criarVeterinario(1);
            $pet = $this->criarPet(1, $vet);

            // 09/12 as 23:59:59 no Brasil.
            // Nao pertence ao dia atual.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-10 02:59:59', 'UTC'),
                'concluido'
            );

            // 10/12 as 00:00 no Brasil.
            // Inicio exato do dia atual.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-10 03:00:00', 'UTC'),
                'concluido'
            );

            // 10/12 as 09:00 no Brasil.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-10 12:00:00', 'UTC'),
                'concluído'
            );

            // 10/12 as 22:00 no Brasil.
            // No banco, ja pertence ao dia 11.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-11 01:00:00', 'UTC'),
                'concluido'
            );

            // Consulta cancelada no dia atual.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-10 15:00:00', 'UTC'),
                'cancelado'
            );

            // Proxima consulta: 10/12 as 23:00.
            $proximo = $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-11 02:00:00', 'UTC'),
                'confirmado'
            );

            // Registro sintetico para verificar
            // o limite exclusivo do dia atual.
            // 11/12 as 00:00 no Brasil.
            $this->agendar(
                $vet,
                $pet,
                Carbon::parse('2026-12-11 03:00:00', 'UTC'),
                'concluido'
            );

            $this->autenticar($vet);

            $this->getJson('/api/dashboard-profissional')
                ->assertOk()
                ->assertJsonPath('data.pets_com_agendamentos', 1)
                ->assertJsonPath('data.agendamentos_total', 7)
                ->assertJsonPath('data.atendimentos_hoje', 3)
                ->assertJsonCount(1, 'data.proximos_agendamentos')
                ->assertJsonPath(
                    'data.proximos_agendamentos.0.id',
                    $proximo->id
                )
                ->assertJsonPath(
                    'data.proximos_agendamentos.0.data_hora',
                    '2026-12-11T02:00:00+00:00'
                );
        } finally {
            $this->travelBack();
        }
    }
    public function test_dashboard_retorna_foto_e_identificacao_do_pet(): void
{
    $vet = $this->criarVeterinario(1);

    $petComFoto = $this->criarPet(1, $vet);
    $petSemFoto = $this->criarPet(2, $vet);

    $petComFoto->update([
        'foto_url' => 'pets/foto-teste.jpg',
    ]);

    $agora = Carbon::now('America/Sao_Paulo');

    $this->agendar(
        $vet,
        $petComFoto,
        $agora->copy()->addDay()->setTime(9, 0),
        'confirmado'
    );

    $this->agendar(
        $vet,
        $petSemFoto,
        $agora->copy()->addDay()->setTime(14, 0),
        'pendente'
    );

    $urlEsperada =
        \Illuminate\Support\Facades\Storage::disk('public')
            ->url('pets/foto-teste.jpg');

    $this->autenticar($vet);

    $this->getJson('/api/dashboard-profissional')
        ->assertOk()
        ->assertJsonCount(
            2,
            'data.proximos_agendamentos'
        )
        ->assertJsonStructure([
            'data' => [
                'proximos_agendamentos' => [
                    '*' => [
                        'id',
                        'pet_id',
                        'pet_nome',
                        'pet_especie',
                        'pet_foto_publica_url',
                        'tutor_nome',
                        'tipo',
                        'data_hora',
                        'status',
                    ],
                ],
            ],
        ])
        ->assertJsonPath(
            'data.proximos_agendamentos.0.pet_id',
            $petComFoto->id
        )
        ->assertJsonPath(
            'data.proximos_agendamentos.0.pet_foto_publica_url',
            $urlEsperada
        )
        ->assertJsonPath(
            'data.proximos_agendamentos.1.pet_id',
            $petSemFoto->id
        )
        ->assertJsonPath(
            'data.proximos_agendamentos.1.pet_foto_publica_url',
            null
        );
}

public function test_dashboard_contabiliza_consultas_ativas_do_dia(): void
{
    $vet = $this->criarVeterinario(1);
    $pet = $this->criarPet(1, $vet);

    $hoje = Carbon::today('America/Sao_Paulo');

    $this->agendar(
        $vet,
        $pet,
        $hoje->copy()->setTime(8, 0),
        'confirmado'
    );

    $this->agendar(
        $vet,
        $pet,
        $hoje->copy()->setTime(9, 0),
        'pendente'
    );

    $this->agendar(
        $vet,
        $pet,
        $hoje->copy()->setTime(10, 0),
        'concluido'
    );

    $this->agendar(
        $vet,
        $pet,
        $hoje->copy()->setTime(11, 0),
        'cancelado'
    );

    $this->agendar(
        $vet,
        $pet,
        $hoje->copy()->addDay()->setTime(9, 0),
        'confirmado'
    );

    $this->autenticar($vet);

    $this->getJson('/api/dashboard-profissional')
        ->assertOk()
        ->assertJsonPath(
            'data.agendamentos_ativos_hoje',
            2
        )
        ->assertJsonPath(
            'data.atendimentos_hoje',
            1
        )
        ->assertJsonPath(
            'data.agendamentos_total',
            5
        );
}

    private function criarVeterinario(
        int $numero
    ): Veterinario {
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
            'data_hora' => $dataHora->copy()
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s'),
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

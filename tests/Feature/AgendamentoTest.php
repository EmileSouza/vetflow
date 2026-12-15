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

class AgendamentoTest extends TestCase
{
    use RefreshDatabase;

    public function test_pode_criar_um_agendamento_com_sucesso(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataLocal = Carbon::now('America/Sao_Paulo')
            ->addDays(7)
            ->setTime(14, 0);

        $dataHora = $dataLocal->format('Y-m-d H:i:s');

        $response = $this->postJson('/api/agendamentos', [
            'data_hora' => $dataHora,
            'veterinario_id' => $vet->id,
            'status' => 'pendente',
            'pet_id' => $pet->id,
        ]);

        $response->assertCreated();

        $this->assertDatabaseHas('agendamentos', [
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => $dataLocal->copy()
                ->setTimezone('UTC')
                ->format('Y-m-d H:i:s'),
            'status' => 'pendente',
        ]);
    }

    public function test_nao_deve_permitir_agendamento_conflitante(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $dataHora = Carbon::now('America/Sao_Paulo')
            ->addDays(7)
            ->setTime(14, 0)
            ->format('Y-m-d H:i:s');

        $dados = [
            'data_hora' => $dataHora,
            'veterinario_id' => $vet->id,
            'status' => 'pendente',
            'pet_id' => $pet->id,
        ];

        $this->postJson('/api/agendamentos', $dados)
            ->assertCreated();

        $this->postJson('/api/agendamentos', $dados)
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'veterinario_id',
            ]);

        $this->assertDatabaseCount('agendamentos', 1);
    }

    // CT-FUSO-002 - NOVO
    // Receber datas com fuso explicito sem
    // aplicar uma segunda conversao incorreta.
    public function test_cria_agendamento_com_fuso_explicito(): void
    {
        $this->travelTo(
            Carbon::parse('2026-12-10 12:00:00', 'UTC')
        );

        try {
            [$vet, $pet] = $this->prepararCenario();

            $this->postJson('/api/agendamentos', [
                'data_hora' => '2026-12-20T14:00:00-03:00',
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'pendente',
            ])->assertCreated();

            $this->assertDatabaseHas('agendamentos', [
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' => '2026-12-20 17:00:00',
                'status' => 'pendente',
            ]);

            // Uma data enviada diretamente em UTC
            // deve manter o mesmo horario no banco.
            $this->postJson('/api/agendamentos', [
                'data_hora' => '2026-12-21T17:00:00Z',
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'pendente',
            ])->assertCreated();

            $this->assertDatabaseHas('agendamentos', [
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' => '2026-12-21 17:00:00',
                'status' => 'pendente',
            ]);

            $this->assertDatabaseCount('agendamentos', 2);
        } finally {
            $this->travelBack();
        }
    }

    // CT-FUSO-003 - NOVO
    // Horarios em fusos diferentes podem
    // representar exatamente o mesmo instante.
    public function test_impede_duplicidade_entre_fusos_diferentes(): void
    {
        $this->travelTo(
            Carbon::parse('2026-12-10 12:00:00', 'UTC')
        );

        try {
            [$vet, $pet] = $this->prepararCenario();

            $dados = [
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'confirmado',
            ];

            // Cria consulta as 14:00 no Brasil.
            $this->postJson('/api/agendamentos', array_merge(
                $dados,
                [
                    'data_hora' => '2026-12-20T14:00:00',
                ]
            ))->assertCreated();

            // Representacoes equivalentes do mesmo instante.
            $horarios = [
                '2026-12-20T17:00:00Z',
                '2026-12-20T17:00:00+00:00',
                '2026-12-20T14:00:00-03:00',
            ];

            foreach ($horarios as $horario) {
                $this->postJson(
                    '/api/agendamentos',
                    array_merge(
                        $dados,
                        ['data_hora' => $horario]
                    )
                )
                    ->assertUnprocessable()
                    ->assertJsonValidationErrors([
                        'veterinario_id',
                    ]);
            }

            $this->assertDatabaseCount('agendamentos', 1);

            $this->assertDatabaseHas('agendamentos', [
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' => '2026-12-20 17:00:00',
                'status' => 'confirmado',
            ]);
        } finally {
            $this->travelBack();
        }
    }

    // CT-FUSO-008 - NOVO
    // A coluna interna horario_reservado deve
    // permanecer no banco, mas nao na API.
    public function test_api_nao_expoe_horario_reservado(): void
    {
        $this->travelTo(
            Carbon::parse('2026-12-10 12:00:00', 'UTC')
        );

        try {
            [$vet, $pet] = $this->prepararCenario();

            $criacao = $this->postJson('/api/agendamentos', [
                'data_hora' => '2026-12-20T14:00:00',
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'confirmado',
            ])->assertCreated();

            $agendamento = Agendamento::query()
                ->where('veterinario_id', $vet->id)
                ->where('pet_id', $pet->id)
                ->firstOrFail();

            // A coluna deve continuar funcionando no banco.
            $this->assertDatabaseHas('agendamentos', [
                'id' => $agendamento->id,
                'data_hora' => '2026-12-20 17:00:00',
                'horario_reservado' => '2026-12-20 17:00:00',
            ]);

            // Verifica a resposta da criacao.
            $this->assertCampoInternoAusente(
                $criacao->json()
            );

            // Verifica a listagem.
            $listagem = $this
                ->getJson('/api/agendamentos')
                ->assertOk()
                ->assertJsonFragment([
                    'id' => $agendamento->id,
                ]);

            $this->assertCampoInternoAusente(
                $listagem->json()
            );

            // Verifica os detalhes da consulta.
            $detalhes = $this->getJson(
                "/api/agendamentos/{$agendamento->id}"
            )
                ->assertOk()
                ->assertJsonFragment([
                    'id' => $agendamento->id,
                ]);

            $this->assertCampoInternoAusente(
                $detalhes->json()
            );

            // Confirma serializacao em ISO 8601 e UTC.
            $detalhes->assertJsonFragment([
                'data_hora' => '2026-12-20T17:00:00.000000Z',
            ]);
        } finally {
            $this->travelBack();
        }
    }

    // CT-FUSO-009 - NOVO
    // O dia UTC pode ser diferente do dia local,
    // sem alterar a validacao do expediente semanal.
    public function test_agendamento_noturno_respeita_dia_local(): void
    {
        $this->travelTo(
            Carbon::parse('2026-12-10 12:00:00', 'UTC')
        );

        try {
            [$vet, $pet] = $this->prepararCenario();

            $vet->forceFill([
                'disponibilidade_configurada' => true,
                'duracao_consulta_minutos' => 30,
            ])->save();

            // Segunda-feira das 21:00 as 23:00.
            $vet->horariosDisponiveis()->create([
                'dia_semana' => 1,
                'hora_inicio' => '21:00',
                'hora_fim' => '23:00',
            ]);

            // 21/12/2026 e segunda-feira.
            // 22:00 locais equivalem a 01:00 UTC
            // da terca-feira, dia 22.
            $this->postJson('/api/agendamentos', [
                'data_hora' => '2026-12-21T22:00:00',
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'pendente',
            ])->assertCreated();

            $this->assertDatabaseHas('agendamentos', [
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'data_hora' => '2026-12-22 01:00:00',
                'status' => 'pendente',
            ]);

            // Terca-feira no horario brasileiro.
            // Nao existe expediente nesse dia.
            $this->postJson('/api/agendamentos', [
                'data_hora' => '2026-12-22T22:00:00',
                'veterinario_id' => $vet->id,
                'pet_id' => $pet->id,
                'status' => 'pendente',
            ])
                ->assertUnprocessable()
                ->assertJsonValidationErrors([
                    'data_hora',
                ]);

            $this->assertDatabaseCount('agendamentos', 1);
        } finally {
            $this->travelBack();
        }
    }

    // Procura a coluna interna em qualquer nivel do JSON,
    // independentemente da estrutura da resposta.
    private function assertCampoInternoAusente(
        array $dados
    ): void {
        $this->assertArrayNotHasKey(
            'horario_reservado',
            $dados
        );

        foreach ($dados as $valor) {
            if (is_array($valor)) {
                $this->assertCampoInternoAusente($valor);
            }
        }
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

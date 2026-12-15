<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Tutor;
use App\Models\User;
use App\Models\Veterinario;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAgendamentosPeriodoTest extends TestCase
{
    use RefreshDatabase;

    // TESTE 1 - Contar agendamentos por semana.
    public function test_admin_consulta_agendamentos_das_ultimas_quatro_semanas(): void
    {
        $admin = $this->criarUsuario(User::PAPEL_ADMIN);

        [$pet, $vet] = $this->criarPetEVeterinario();

        // Uma consulta em cada semana.
        $this->criarAgendamento($pet, $vet, 27);
        $this->criarAgendamento($pet, $vet, 15);
        $this->criarAgendamento($pet, $vet, 8);
        $this->criarAgendamento($pet, $vet, 0);

        // Fora do periodo.
        $this->criarAgendamento($pet, $vet, 28);

        // Dia futuro.
        $this->criarAgendamento($pet, $vet, -1);

        $response = $this
            ->actingAs($admin, 'admin')
            ->getJson(
                '/admin/dashboard/agendamentos-por-periodo'
            );

        $response
            ->assertOk()
            ->assertJsonPath('data.total_periodo', 4)
            ->assertJsonCount(4, 'data.semanas')
            ->assertJsonPath('data.semanas.0.quantidade', 1)
            ->assertJsonPath('data.semanas.1.quantidade', 1)
            ->assertJsonPath('data.semanas.2.quantidade', 1)
            ->assertJsonPath('data.semanas.3.quantidade', 1);
    }

    // TESTE 2 - Investidor consulta indicadores agregados.
    public function test_investidor_pode_consultar_grafico(): void
    {
        $investidor = $this->criarUsuario(
            User::PAPEL_INVESTIDOR
        );

        $response = $this
            ->actingAs($investidor, 'admin')
            ->getJson(
                '/admin/dashboard/agendamentos-por-periodo'
            );

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'periodo',
                    'total_periodo',
                    'semanas',
                ],
            ])
            ->assertJsonMissingPath('data.veterinarios');
    }

    // TESTE 3 - Visitante sem sessao nao pode consultar.
    public function test_visitante_nao_pode_consultar_grafico(): void
    {
        $this->getJson(
            '/admin/dashboard/agendamentos-por-periodo'
        )->assertForbidden();
    }

    // TESTE 4 - Administrador inativo nao pode consultar.
    public function test_admin_inativo_nao_pode_consultar_grafico(): void
    {
        $admin = $this->criarUsuario(
            User::PAPEL_ADMIN,
            false
        );

        $this
            ->actingAs($admin, 'admin')
            ->getJson(
                '/admin/dashboard/agendamentos-por-periodo'
            )
            ->assertForbidden();
    }

    // TESTE 5 - Veterinario nao acessa indicadores admin.
    public function test_veterinario_nao_pode_consultar_grafico(): void
    {
        $vet = Veterinario::create([
            'nome' => 'Veterinario Teste',
            'email' => 'vet.grafico@example.test',
            'password' => 'SenhaForte123!',
            'crmv' => 'TESTE-GRAFICO-001',
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);

        $this
            ->actingAs($vet, 'web')
            ->getJson(
                '/admin/dashboard/agendamentos-por-periodo'
            )
            ->assertForbidden();
    }

    // CT-FUSO-007 - NOVO
    // Valida os limites locais dos periodos semanais.
    public function test_grafico_respeita_limites_dos_dias_brasileiros(): void
    {
        // No Brasil: 10/12/2026 as 22:30.
        $this->travelTo(
            Carbon::parse('2026-12-11 01:30:00', 'UTC')
        );

        try {
            $admin = $this->criarUsuario(User::PAPEL_ADMIN);

            [$pet, $vet] = $this->criarPetEVeterinario();

            // Antes do inicio do periodo.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-11-13 02:59:59'
            );

            // Inicio exato da primeira semana.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-11-13 03:00:00'
            );

            // Ultimo segundo da primeira semana.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-11-20 02:59:59'
            );

            // Inicio da segunda semana.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-11-20 03:00:00'
            );

            // Inicio da terceira semana.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-11-27 03:00:00'
            );

            // Inicio da quarta semana.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-12-04 03:00:00'
            );

            // Ultimo segundo do dia brasileiro atual.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-12-11 02:59:59'
            );

            // Inicio do dia seguinte no Brasil.
            // Deve ficar fora do grafico.
            $this->criarAgendamentoUtc(
                $pet,
                $vet,
                '2026-12-11 03:00:00'
            );

            $this
                ->actingAs($admin, 'admin')
                ->getJson(
                    '/admin/dashboard/agendamentos-por-periodo'
                )
                ->assertOk()
                ->assertJsonPath('data.total_periodo', 6)
                ->assertJsonCount(4, 'data.semanas')

                // Semana 1.
                ->assertJsonPath(
                    'data.semanas.0.inicio',
                    '2026-11-13'
                )
                ->assertJsonPath(
                    'data.semanas.0.fim',
                    '2026-11-19'
                )
                ->assertJsonPath(
                    'data.semanas.0.quantidade',
                    2
                )

                // Semana 2.
                ->assertJsonPath(
                    'data.semanas.1.inicio',
                    '2026-11-20'
                )
                ->assertJsonPath(
                    'data.semanas.1.fim',
                    '2026-11-26'
                )
                ->assertJsonPath(
                    'data.semanas.1.quantidade',
                    1
                )

                // Semana 3.
                ->assertJsonPath(
                    'data.semanas.2.inicio',
                    '2026-11-27'
                )
                ->assertJsonPath(
                    'data.semanas.2.fim',
                    '2026-12-03'
                )
                ->assertJsonPath(
                    'data.semanas.2.quantidade',
                    1
                )

                // Semana 4.
                ->assertJsonPath(
                    'data.semanas.3.inicio',
                    '2026-12-04'
                )
                ->assertJsonPath(
                    'data.semanas.3.fim',
                    '2026-12-10'
                )
                ->assertJsonPath(
                    'data.semanas.3.quantidade',
                    2
                );
        } finally {
            $this->travelBack();
        }
    }

    private function criarUsuario(
        string $papel,
        bool $ativo = true
    ): User {
        $usuario = User::factory()->create();

        $usuario->papel = $papel;
        $usuario->ativo = $ativo;
        $usuario->save();

        return $usuario;
    }

    private function criarPetEVeterinario(): array
    {
        $tutor = Tutor::create([
            'nome' => 'Tutor Teste',
            'cpf' => '123.456.789-00',
            'telefone' => '31999999999',
            'email' => 'tutor.grafico@example.test',
            'endereco' => 'Rua Teste, 100',
        ]);

        $pet = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        $vet = Veterinario::create([
            'nome' => 'Veterinario Grafico',
            'email' => 'vet.grafico@example.test',
            'password' => 'SenhaForte123!',
            'crmv' => 'TESTE-GRAFICO-001',
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);

        return [$pet, $vet];
    }

    private function criarAgendamento(
        Pet $pet,
        Veterinario $vet,
        int $diasAtras
    ): void {
        $dataHora = Carbon::now('America/Sao_Paulo')
            ->subDays($diasAtras)
            ->setTime(14, 0)
            ->setTimezone('UTC')
            ->format('Y-m-d H:i:s');

        $this->criarAgendamentoUtc(
            $pet,
            $vet,
            $dataHora
        );
    }

    private function criarAgendamentoUtc(
        Pet $pet,
        Veterinario $vet,
        string $dataHora
    ): void {
        Agendamento::create([
            'data_hora' => $dataHora,
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'status' => 'pendente',
        ]);
    }
}

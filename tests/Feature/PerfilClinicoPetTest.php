<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerfilClinicoPetTest extends TestCase
{
    use RefreshDatabase;

    private function criarVeterinario(
        int $numero = 1
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => "Veterinario Teste {$numero}",
            'email' => "vet.clinico.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-CLINICO-{$numero}",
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

    private function criarTutor(
        Veterinario $vet,
        int $numero = 1
    ): Tutor {
        $tutor = Tutor::create([
            'nome' => "Tutor Teste {$numero}",
            'cpf' => sprintf(
                '000.000.%03d-%02d',
                $numero,
                $numero
            ),
            'telefone' => '(31) 99999-9999',
            'email' => "tutor.clinico.{$numero}@example.test",
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        return $tutor;
    }

    private function prepararCenario(): array
    {
        $vet = $this->criarVeterinario();

        $tutor = $this->criarTutor($vet);

        $pet = Pet::create([
            'nome' => 'Fifi',
            'especie' => 'Gato',
            'raca' => 'SRD',
            'tutor_id' => $tutor->id,
        ]);

        Sanctum::actingAs($vet);

        return [$vet, $tutor, $pet];
    }

    private function dadosClinicos(): array
    {
        return [
            'sexo' => 'femea',
            'castrado' => true,
            'peso_inicial_kg' => '4.50',
            'peso_inicial_data' => now()
                ->subDay()
                ->toDateString(),

            'alergias' => 'Alergia registrada para teste',
            'contraindicacoes' => 'Contraindicacao registrada',
            'restricoes_clinicas' => 'Restricao registrada',
            'doencas_cronicas' => 'Nenhuma conhecida',
            'medicamentos_em_uso' => 'Nenhum conhecido',
            'historico_cirurgico' => 'Castração',
            'observacoes_clinicas' => 'Paciente agitado',
        ];
    }

    private function dadosCadastro(Tutor $tutor): array
    {
        return [
            'nome' => 'Luna',
            'especie' => 'Gato',
            'raca' => 'SRD',
            'tutor_id' => $tutor->id,
        ];
    }

    public function test_pet_antigo_retorna_campos_clinicos_nulos(): void
    {
        [, , $pet] = $this->prepararCenario();

        $resposta = $this->getJson("/api/pets/{$pet->id}")
            ->assertOk()
            ->assertJsonStructure(
                array_keys($this->dadosClinicos())
            );

        foreach ($this->dadosClinicos() as $campo => $valor) {
            $resposta->assertJsonPath($campo, null);
        }
    }

    public function test_cadastro_sem_informacoes_clinicas_e_permitido(): void
    {
        [, $tutor] = $this->prepararCenario();

        $resposta = $this->postJson(
            '/api/pets',
            $this->dadosCadastro($tutor)
        )->assertCreated();

        $resposta->assertJsonStructure(
            array_keys($this->dadosClinicos())
        );

        foreach ($this->dadosClinicos() as $campo => $valor) {
            $resposta->assertJsonPath($campo, null);
        }

        $this->assertDatabaseHas('pets', [
            'id' => $resposta->json('id'),
            'nome' => 'Luna',
            'alergias' => null,
            'castrado' => null,
        ]);
    }

    public function test_cadastro_completo_persiste_perfil_clinico(): void
    {
        [, $tutor] = $this->prepararCenario();

        $clinico = $this->dadosClinicos();

        $resposta = $this->postJson('/api/pets', [
            ...$this->dadosCadastro($tutor),
            ...$clinico,
        ])->assertCreated();

        $id = $resposta->json('id');

        $detalhe = $this->getJson("/api/pets/{$id}")
            ->assertOk();

        foreach ($clinico as $campo => $valor) {
            $detalhe->assertJsonPath($campo, $valor);
        }

        $this->assertDatabaseHas('pets', [
            'id' => $id,
            'sexo' => 'femea',
            'castrado' => true,
            'peso_inicial_kg' => '4.50',
            'historico_cirurgico' => 'Castração',
        ]);
    }

    public function test_edicao_diferencia_nao_informado_de_nenhuma_conhecida(): void
    {
        [, , $pet] = $this->prepararCenario();

        $this->putJson("/api/pets/{$pet->id}", [
            'sexo' => 'macho',
            'castrado' => false,
            'alergias' => 'Nenhuma conhecida',
            'contraindicacoes' => 'Não informado',
            'historico_cirurgico' => 'Não informado',
        ])
            ->assertOk()
            ->assertJsonPath('sexo', 'macho')
            ->assertJsonPath('castrado', false);

        $this->getJson("/api/pets/{$pet->id}")
            ->assertOk()
            ->assertJsonPath(
                'alergias',
                'Nenhuma conhecida'
            )
            ->assertJsonPath(
                'contraindicacoes',
                'Não informado'
            )
            ->assertJsonPath(
                'historico_cirurgico',
                'Não informado'
            )
            ->assertJsonPath('castrado', false);

        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            'castrado' => false,
            'alergias' => 'Nenhuma conhecida',
            'contraindicacoes' => 'Não informado',
        ]);
    }

    public function test_permite_limpar_informacoes_clinicas(): void
    {
        [, , $pet] = $this->prepararCenario();

        $pet->update($this->dadosClinicos());

        $dadosNulos = array_fill_keys(
            array_keys($this->dadosClinicos()),
            null
        );

        $this->putJson(
            "/api/pets/{$pet->id}",
            $dadosNulos
        )->assertOk();

        $detalhe = $this->getJson("/api/pets/{$pet->id}")
            ->assertOk()
            ->assertJsonStructure(array_keys($dadosNulos));

        foreach ($dadosNulos as $campo => $valor) {
            $detalhe->assertJsonPath($campo, null);
        }

        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            ...$dadosNulos,
        ]);
    }

    public function test_dados_clinicos_invalidos_sao_rejeitados(): void
    {
        [, , $pet] = $this->prepararCenario();

        $dadosInvalidos = [
            'sexo' => 'invalido',
            'castrado' => 'invalido',
            'peso_inicial_kg' => -5,
            'peso_inicial_data' => now()
                ->addDays(2)
                ->toDateString(),
            'alergias' => str_repeat('A', 3001),
        ];

        $this->putJson(
            "/api/pets/{$pet->id}",
            $dadosInvalidos
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors(
                array_keys($dadosInvalidos)
            );

        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            'sexo' => null,
            'castrado' => null,
            'peso_inicial_kg' => null,
            'alergias' => null,
        ]);
    }

    public function test_data_de_pesagem_exige_peso(): void
    {
        [, , $pet] = $this->prepararCenario();

        $this->putJson("/api/pets/{$pet->id}", [
            'peso_inicial_kg' => null,
            'peso_inicial_data' => now()
                ->subDay()
                ->toDateString(),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'peso_inicial_kg',
            ]);
    }

    public function test_listagem_geral_nao_expoe_historico_clinico(): void
    {
        [, , $pet] = $this->prepararCenario();

        $pet->update($this->dadosClinicos());

        $resposta = $this->getJson('/api/pets')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $pet->id)
            ->assertJsonPath('data.0.nome', 'Fifi');

        foreach ($this->dadosClinicos() as $campo => $valor) {
            $resposta->assertJsonMissingPath(
                "data.0.{$campo}"
            );
        }

        $this->getJson("/api/pets/{$pet->id}")
            ->assertOk()
            ->assertJsonPath(
                'alergias',
                'Alergia registrada para teste'
            );
    }

    public function test_outro_veterinario_nao_acessa_nem_altera_perfil_clinico(): void
    {
        [, , $pet] = $this->prepararCenario();

        $pet->update([
            'alergias' => 'Informação clínica protegida',
        ]);

        $outroVet = $this->criarVeterinario(2);

        Sanctum::actingAs($outroVet);

        $this->getJson("/api/pets/{$pet->id}")
            ->assertNotFound();

        $this->putJson("/api/pets/{$pet->id}", [
            'alergias' => 'Alteracao indevida',
        ])->assertNotFound();

        $this->getJson('/api/pets')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->assertDatabaseHas('pets', [
            'id' => $pet->id,
            'alergias' => 'Informação clínica protegida',
        ]);
    }
}
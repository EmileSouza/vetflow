<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IsolamentoMutacoesTest extends TestCase
{
    use RefreshDatabase;

    private Veterinario $lucas;
    private Veterinario $camila;
    private Tutor $tutorCamila;
    private Pet $petCamila;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lucas = $this->criarVeterinario(1);
        $this->camila = $this->criarVeterinario(2);

        $this->tutorCamila = $this->criarTutor(
            $this->camila,
            2
        );

        $this->petCamila = Pet::create([
            'nome' => 'Fifi',
            'especie' => 'Gato',
            'tutor_id' => $this->tutorCamila->id,
        ]);

        // Todos os testes comecam autenticados
        // como Lucas, nunca como Camila.
        Sanctum::actingAs($this->lucas);
    }

    public function test_lucas_nao_edita_tutor_da_camila(): void
    {
        $this->patchJson(
            "/api/tutores/{$this->tutorCamila->id}",
            ['nome' => 'Nome alterado indevidamente']
        )->assertNotFound();

        $this->assertDatabaseHas('tutores', [
            'id' => $this->tutorCamila->id,
            'nome' => 'Tutor Teste 2',
        ]);
    }

    public function test_lucas_nao_exclui_tutor_da_camila(): void
    {
        $this->deleteJson(
            "/api/tutores/{$this->tutorCamila->id}"
        )->assertNotFound();

        $this->assertDatabaseHas('tutores', [
            'id' => $this->tutorCamila->id,
        ]);
    }

    public function test_lucas_nao_edita_pet_da_camila(): void
    {
        $this->patchJson(
            "/api/pets/{$this->petCamila->id}",
            ['nome' => 'Pet alterado indevidamente']
        )->assertNotFound();

        $this->assertDatabaseHas('pets', [
            'id' => $this->petCamila->id,
            'nome' => 'Fifi',
        ]);
    }

    public function test_lucas_nao_exclui_pet_da_camila(): void
    {
        $this->deleteJson(
            "/api/pets/{$this->petCamila->id}"
        )->assertNotFound();

        $this->assertDatabaseHas('pets', [
            'id' => $this->petCamila->id,
        ]);
    }

    public function test_lucas_exclui_pet_proprio_sem_historico(): void
    {
        $tutorLucas = $this->criarTutor(
            $this->lucas,
            1
        );

        $petLucas = Pet::create([
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutorLucas->id,
        ]);

        $this->deleteJson(
            "/api/pets/{$petLucas->id}"
        )->assertNoContent();

        $this->assertDatabaseMissing('pets', [
            'id' => $petLucas->id,
        ]);

        // O pet de Camila permanece intacto.
        $this->assertDatabaseHas('pets', [
            'id' => $this->petCamila->id,
        ]);
    }

    private function criarVeterinario(
        int $numero
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => "Veterinario Teste {$numero}",
            'email' => "vet.mutacoes.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-MUTACOES-{$numero}",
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
        int $numero
    ): Tutor {
        $tutor = Tutor::create([
            'nome' => "Tutor Teste {$numero}",
            'cpf' => sprintf(
                '000.111.%03d-%02d',
                $numero,
                $numero
            ),
            'telefone' => '(31) 99999-9999',
            'email' => "tutor.mutacoes.{$numero}@example.test",
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        return $tutor;
    }
}

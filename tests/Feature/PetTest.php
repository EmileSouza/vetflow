<?php

namespace Tests\Feature;

use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PetTest extends TestCase
{
    use RefreshDatabase;

    private Veterinario $veterinarioTeste;

    protected function setUp(): void
    {
        parent::setUp();

        $vet = Veterinario::create([
            'nome' => 'Dr. Carlos',
            'email' => 'carlos@vet.com',
            'password' => 'senha123',
            'crmv' => 'CRMV-123',
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'simulado',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->veterinarioTeste = $vet;

        Sanctum::actingAs($vet);
    }

    public function test_pode_criar_um_pet_para_um_tutor_existente()
    {
        $tutor = $this->criarTutor(
            'Carlos Mendes',
            '987.654.321-00',
            'carlos@email.com'
        );

        $response = $this->postJson('/api/pets', [
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'raca' => 'Vira-lata',
            'tutor_id' => $tutor->id,
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('pets', [
            'nome' => 'Rex',
            'tutor_id' => $tutor->id,
        ]);
    }

    public function test_nao_deve_permitir_criar_pet_sem_tutor_valido()
    {
        $this->postJson('/api/pets', [
            'nome' => 'Miau',
            'especie' => 'Gato',
            'tutor_id' => 999,
        ])->assertStatus(422);
    }

    public function test_pode_fazer_upload_da_foto_do_pet_com_sucesso()
    {
        Storage::fake('public');

        $tutor = $this->criarTutor(
            'Ana Paula',
            '111.111.111-11',
            'ana@email.com'
        );

        $file = UploadedFile::fake()
            ->image('rex.jpg')
            ->size(500);

        $response = $this->postJson('/api/pets', [
            'nome' => 'Rex',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
            'foto' => $file,
        ]);

        $response->assertStatus(201);

        $response->assertJsonStructure([
            'id',
            'nome',
            'foto_url',
            'foto_publica_url',
        ]);

        Storage::disk('public')->assertExists(
            'pets/' . $file->hashName()
        );
    }

    public function test_nao_deve_permitir_upload_de_arquivo_invalido_ou_muito_pesado()
    {
        Storage::fake('public');

        $tutor = $this->criarTutor(
            'Carlos',
            '222.222.222-22',
            'carlos2@email.com'
        );

        $file = UploadedFile::fake()
            ->create('documento.pdf', 100);

        $response = $this->postJson('/api/pets', [
            'nome' => 'Miau',
            'especie' => 'Gato',
            'tutor_id' => $tutor->id,
            'foto' => $file,
        ]);

        $response->assertStatus(422);

        $response->assertJsonValidationErrors([
            'foto',
        ]);
    }

    private function criarTutor(
        string $nome,
        string $cpf,
        string $email
    ): Tutor {
        $tutor = Tutor::create([
            'nome' => $nome,
            'cpf' => $cpf,
            'telefone' => '(31) 99999-9999',
            'email' => $email,
            'endereco' => 'Rua Teste',
        ]);

        $tutor->veterinario_id =
            $this->veterinarioTeste->id;

        $tutor->save();

        return $tutor;
    }
}

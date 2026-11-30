<?php

namespace Tests\Feature;

use App\Models\Pet;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class IsolamentoProfissionalTest extends TestCase
{
    use RefreshDatabase;

    public function test_veterinarios_podem_cadastrar_mesmo_cpf_em_contas_separadas(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($lucas);
        $this->cadastrarTutor('Tutor Lucas');

        Sanctum::actingAs($camila);
        $this->cadastrarTutor('Tutor Camila');

        $this->assertDatabaseCount('tutores', 2);

        $this->assertDatabaseHas('tutores', [
            'nome' => 'Tutor Lucas',
            'veterinario_id' => $lucas->id,
        ]);

        $this->assertDatabaseHas('tutores', [
            'nome' => 'Tutor Camila',
            'veterinario_id' => $camila->id,
        ]);
    }

    public function test_lucas_nao_consulta_tutor_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($camila);

        $tutorId = $this->cadastrarTutor('Tutor Camila');

        Sanctum::actingAs($lucas);

        $this->getJson("/api/tutores/{$tutorId}")
            ->assertNotFound();

        $this->getJson('/api/tutores')
            ->assertOk()
            ->assertJsonMissing([
                'nome' => 'Tutor Camila',
            ]);
    }

    public function test_lucas_nao_cadastra_pet_com_tutor_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($camila);

        $tutorCamila = $this->cadastrarTutor(
            'Tutor Camila'
        );

        Sanctum::actingAs($lucas);

        $this->postJson('/api/pets', [
            'nome' => 'Pet Indevido',
            'especie' => 'Gato',
            'tutor_id' => $tutorCamila,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['tutor_id']);

        $this->assertDatabaseCount('pets', 0);
    }

    public function test_lucas_nao_visualiza_pet_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($camila);

        $tutorId = $this->cadastrarTutor(
            'Tutor Camila'
        );

        $petId = $this->cadastrarPet(
            $tutorId,
            'Pet Camila'
        );

        Sanctum::actingAs($lucas);

        $this->getJson("/api/pets/{$petId}")
            ->assertNotFound();

        $this->getJson('/api/pets')
            ->assertOk()
            ->assertJsonMissing([
                'nome' => 'Pet Camila',
            ]);
    }

    public function test_lucas_nao_agenda_em_nome_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($lucas);

        $tutorId = $this->cadastrarTutor(
            'Tutor Lucas'
        );

        $petId = $this->cadastrarPet(
            $tutorId,
            'Pet Lucas'
        );

        $this->postJson('/api/agendamentos', [
            'data_hora' => now()
                ->addDays(5)
                ->setTime(14, 0)
                ->format('Y-m-d H:i:s'),
            'veterinario_id' => $camila->id,
            'pet_id' => $petId,
            'status' => 'pendente',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'veterinario_id',
            ]);

        $this->assertDatabaseCount(
            'agendamentos',
            0
        );
    }

    public function test_lucas_nao_agenda_pet_da_camila(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        Sanctum::actingAs($camila);

        $tutorId = $this->cadastrarTutor(
            'Tutor Camila'
        );

        $petId = $this->cadastrarPet(
            $tutorId,
            'Pet Camila'
        );

        Sanctum::actingAs($lucas);

        $this->postJson('/api/agendamentos', [
            'data_hora' => now()
                ->addDays(6)
                ->setTime(10, 0)
                ->format('Y-m-d H:i:s'),
            'pet_id' => $petId,
            'status' => 'pendente',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pet_id']);

        $this->assertDatabaseCount(
            'agendamentos',
            0
        );
    }

    public function test_veterinarios_diferentes_podem_agendar_no_mesmo_horario(): void
    {
        $lucas = $this->criarVeterinario(1);
        $camila = $this->criarVeterinario(2);

        $horario = now()
            ->addDays(8)
            ->setTime(10, 0)
            ->format('Y-m-d H:i:s');

        Sanctum::actingAs($lucas);

        $tutorLucas = $this->cadastrarTutor(
            'Tutor Lucas'
        );

        $petLucas = $this->cadastrarPet(
            $tutorLucas,
            'Pet Lucas'
        );

        $this->postJson('/api/agendamentos', [
            'data_hora' => $horario,
            'pet_id' => $petLucas,
        ])->assertCreated();

        Sanctum::actingAs($camila);

        $tutorCamila = $this->cadastrarTutor(
            'Tutor Camila'
        );

        $petCamila = $this->cadastrarPet(
            $tutorCamila,
            'Pet Camila'
        );

        $this->postJson('/api/agendamentos', [
            'data_hora' => $horario,
            'pet_id' => $petCamila,
        ])->assertCreated();

        $this->assertDatabaseCount(
            'agendamentos',
            2
        );
    }

    public function test_upload_da_foto_salva_arquivo(): void
    {
        Storage::fake('public');

        $lucas = $this->criarVeterinario(1);

        Sanctum::actingAs($lucas);

        $tutorId = $this->cadastrarTutor(
            'Tutor Lucas'
        );

        $response = $this->postJson('/api/pets', [
            'nome' => 'Pet com Foto',
            'especie' => 'Cachorro',
            'tutor_id' => $tutorId,
            'foto' => UploadedFile::fake()
                ->image('pet.jpg')
                ->size(300),
        ]);

        $response->assertCreated()
            ->assertJsonStructure([
                'id',
                'foto_url',
                'foto_publica_url',
            ]);

        Storage::disk('public')->assertExists(
            $response->json('foto_url')
        );
    }

    private function criarVeterinario(int $numero): Veterinario
    {
        $vet = Veterinario::create([
            'nome' => "Veterinario {$numero}",
            'email' => "vet.{$numero}@example.test",
            'password' => 'SenhaSegura123!',
            'crmv' => "TESTE-ISO-{$numero}",
        ]);

        $vet->forceFill([
            'ativo' => true,
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'email_verified_at' => now(),
        ])->save();

        return $vet;
    }

    private function cadastrarTutor(string $nome): int
    {
        $response = $this->postJson('/api/tutores', [
            'nome' => $nome,
            'cpf' => '123.456.789-00',
            'telefone' => '(31) 99999-9999',
            'email' => 'tutor@example.test',
            'endereco' => 'Rua Teste',
        ]);

        $response->assertCreated();

        return $response->json('id');
    }

    private function cadastrarPet(
        int $tutorId,
        string $nome
    ): int {
        $response = $this->postJson('/api/pets', [
            'nome' => $nome,
            'especie' => 'Cachorro',
            'tutor_id' => $tutorId,
        ]);

        $response->assertCreated();

        return $response->json('id');
    }
}

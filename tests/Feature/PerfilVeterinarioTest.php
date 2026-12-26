<?php

namespace Tests\Feature;

use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PerfilVeterinarioTest extends TestCase
{
    use RefreshDatabase;

    private function criarVeterinario(
        string $identificador = 'lucas'
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => ucfirst($identificador) . ' Teste',
            'email' => $identificador . '@vetflow.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'CRMV-' . strtoupper($identificador),
            'telefone' => '(31) 99999-9999',
            'especialidade' => 'Clínica geral',
            'cidade' => 'Belo Horizonte',
            'uf' => 'MG',
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'crmv_uf' => 'MG',
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        return $vet;
    }

    private function enviarFoto(
        string $nome = 'perfil.png'
    ) {
        return $this->post(
            '/api/meu-perfil/foto',
            [
                'foto' => UploadedFile::fake()->image(
                    $nome,
                    300,
                    300
                ),
            ],
            [
                'Accept' => 'application/json',
            ]
        );
    }

    public function test_visitante_nao_acessa_perfil(): void
    {
        $this->getJson('/api/meu-perfil')
            ->assertUnauthorized();

        $this->patchJson('/api/meu-perfil', [
            'nome' => 'Nome indevido',
        ])->assertUnauthorized();

        $this->postJson('/api/meu-perfil/foto')
            ->assertUnauthorized();

        $this->deleteJson('/api/meu-perfil/foto')
            ->assertUnauthorized();
    }

    public function test_email_nao_confirmado_bloqueia_perfil(): void
    {
        $vet = $this->criarVeterinario();

        $vet->forceFill([
            'email_verified_at' => null,
        ])->save();

        Sanctum::actingAs($vet);

        $this->getJson('/api/meu-perfil')
            ->assertForbidden();

        $this->patchJson('/api/meu-perfil', [
            'nome' => 'Nome alterado',
        ])->assertForbidden();
    }

    public function test_perfil_retorna_dados_da_conta_autenticada(): void
    {
        $vet = $this->criarVeterinario();

        $this->criarVeterinario('camila');

        Sanctum::actingAs($vet);

        $this->getJson('/api/meu-perfil')
            ->assertOk()
            ->assertJsonPath('data.id', $vet->id)
            ->assertJsonPath('data.nome', $vet->nome)
            ->assertJsonPath('data.email', $vet->email)
            ->assertJsonPath('data.crmv', $vet->crmv)
            ->assertJsonPath('data.ativo', true)
            ->assertJsonPath('data.status_crmv', 'aprovado')
            ->assertJsonPath('data.foto_publica_url', null)
            ->assertJsonMissingPath('data.password')
            ->assertJsonMissingPath('data.remember_token');
    }

    public function test_atualiza_somente_o_proprio_perfil(): void
    {
        $lucas = $this->criarVeterinario();

        $camila = $this->criarVeterinario('camila');

        Sanctum::actingAs($lucas);

        $dados = [
            'nome' => 'Lucas Henrique Martins',
            'telefone' => '(31) 98876-5432',
            'especialidade' => 'Clínica de pequenos animais',
            'cidade' => 'Ibirité',
            'uf' => 'MG',
        ];

        $this->patchJson('/api/meu-perfil', $dados)
            ->assertOk()
            ->assertJsonPath(
                'data.nome',
                $dados['nome']
            )
            ->assertJsonPath(
                'data.especialidade',
                $dados['especialidade']
            );

        $this->assertDatabaseHas('veterinarios', [
            'id' => $lucas->id,
            ...$dados,
        ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $camila->id,
            'nome' => $camila->nome,
            'email' => $camila->email,
            'especialidade' => $camila->especialidade,
        ]);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.nome',
                $dados['nome']
            );
    }

    public function test_campos_protegidos_nao_podem_ser_alterados(): void
    {
        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $senhaOriginal = $vet->getRawOriginal('password');

        $this->patchJson('/api/meu-perfil', [
            'nome' => 'Alteração indevida',
            'email' => 'outro@vetflow.test',
            'crmv' => 'CRMV-ALTERADO',
            'crmv_uf' => 'SP',
            'status_crmv' => 'pendente',
            'ativo' => false,
            'email_verified_at' => null,
            'password' => 'OutraSenha123!',
            'foto_url' => 'arquivo-indevido.png',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'email',
                'crmv',
                'crmv_uf',
                'status_crmv',
                'ativo',
                'email_verified_at',
                'password',
                'foto_url',
            ]);

        $atualizado = $vet->fresh();

        $this->assertSame($vet->nome, $atualizado->nome);
        $this->assertSame($vet->email, $atualizado->email);
        $this->assertSame($vet->crmv, $atualizado->crmv);

        $this->assertSame(
            $senhaOriginal,
            $atualizado->getRawOriginal('password')
        );

        $this->assertSame(
            'aprovado',
            $atualizado->status_crmv
        );

        $this->assertTrue($atualizado->ativo);
        $this->assertNull($atualizado->foto_url);
    }

    public function test_nao_permite_alterar_perfil_de_outro_usuario(): void
    {
        $lucas = $this->criarVeterinario();

        $camila = $this->criarVeterinario('camila');

        Sanctum::actingAs($lucas);

        $this->patchJson('/api/meu-perfil', [
            'id' => $camila->id,
            'veterinario_id' => $camila->id,
            'nome' => 'Nome indevido',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'id',
                'veterinario_id',
            ]);

        $this->assertSame(
            $camila->nome,
            $camila->fresh()->nome
        );

        $this->assertSame(
            $lucas->nome,
            $lucas->fresh()->nome
        );
    }

    public function test_dados_invalidos_sao_rejeitados(): void
    {
        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->patchJson('/api/meu-perfil', [
            'nome' => '',
            'telefone' => str_repeat('1', 31),
            'especialidade' => str_repeat('A', 256),
            'cidade' => str_repeat('A', 101),
            'uf' => 'XX',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'nome',
                'telefone',
                'especialidade',
                'cidade',
                'uf',
            ]);
    }

    public function test_localizacao_e_obrigatoria_na_edicao(): void
    {
        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->patchJson('/api/meu-perfil', [
            'cidade' => null,
            'uf' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'cidade',
                'uf',
            ]);

        $this->assertDatabaseHas('veterinarios', [
            'id' => $vet->id,
            'cidade' => $vet->cidade,
            'uf' => $vet->uf,
        ]);
    }

    public function test_upload_da_foto_atualiza_perfil_e_sessao(): void
    {
        Storage::fake('public');

        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->enviarFoto()
            ->assertOk();

        $caminho = $vet->fresh()->foto_url;

        $this->assertNotNull($caminho);

        Storage::disk('public')->assertExists($caminho);

        $url = Storage::disk('public')->url($caminho);

        $this->getJson('/api/meu-perfil')
            ->assertOk()
            ->assertJsonPath(
                'data.foto_publica_url',
                $url
            );

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.foto_publica_url',
                $url
            );
    }

    public function test_substituir_foto_remove_arquivo_anterior(): void
    {
        Storage::fake('public');

        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->enviarFoto('primeira.png')
            ->assertOk();

        $fotoAntiga = $vet->fresh()->foto_url;

        $this->assertNotNull($fotoAntiga);

        $this->enviarFoto('segunda.png')
            ->assertOk();

        $fotoNova = $vet->fresh()->foto_url;

        $this->assertNotNull($fotoNova);

        $this->assertNotSame($fotoAntiga, $fotoNova);

        Storage::disk('public')->assertMissing($fotoAntiga);

        Storage::disk('public')->assertExists($fotoNova);
    }

    public function test_remover_foto_atualiza_perfil_e_sessao(): void
    {
        Storage::fake('public');

        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->enviarFoto()
            ->assertOk();

        $caminho = $vet->fresh()->foto_url;

        $this->assertNotNull($caminho);

        $this->deleteJson('/api/meu-perfil/foto')
            ->assertOk()
            ->assertJsonPath(
                'data.foto_publica_url',
                null
            );

        $this->assertNull($vet->fresh()->foto_url);

        Storage::disk('public')->assertMissing($caminho);

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.foto_publica_url',
                null
            );
    }

    public function test_rejeita_arquivos_invalidos_e_fotos_grandes(): void
    {
        Storage::fake('public');

        $vet = $this->criarVeterinario();

        Sanctum::actingAs($vet);

        $this->post('/api/meu-perfil/foto', [
            'foto' => UploadedFile::fake()->create(
                'documento.pdf',
                100,
                'application/pdf'
            ),
        ], [
            'Accept' => 'application/json',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        $this->post('/api/meu-perfil/foto', [
            'foto' => UploadedFile::fake()
                ->image('imagem.png')
                ->size(2049),
        ], [
            'Accept' => 'application/json',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('foto');

        $this->assertNull($vet->fresh()->foto_url);

        $this->assertEmpty(
            Storage::disk('public')
                ->allFiles('veterinarios/perfil')
        );
    }

    public function test_upload_de_uma_conta_nao_remove_foto_de_outra(): void
    {
        Storage::fake('public');

        $lucas = $this->criarVeterinario();

        $camila = $this->criarVeterinario('camila');

        Sanctum::actingAs($camila);

        $this->enviarFoto('camila.png')
            ->assertOk();

        $fotoCamila = $camila->fresh()->foto_url;

        $this->assertNotNull($fotoCamila);

        Sanctum::actingAs($lucas);

        $this->enviarFoto('lucas.png')
            ->assertOk();

        $this->deleteJson('/api/meu-perfil/foto')
            ->assertOk();

        Storage::disk('public')->assertExists(
            $fotoCamila
        );

        $this->assertSame(
            $fotoCamila,
            $camila->fresh()->foto_url
        );

        $this->assertNull($lucas->fresh()->foto_url);
    }
}
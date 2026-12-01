<?php

namespace Tests\Feature;

use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function criarVeterinario(): Veterinario
    {
        return Veterinario::create([
            'nome' => 'Dra. Ana Teste',
            'email' => 'ana.security@example.test',
            'password' => 'SenhaForte123!',
            'crmv' => 'MG-SECURITY-001',
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);
    }

    public function test_login_bloqueia_apos_cinco_tentativas(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.81',
        ]);

        $dados = [
            'email' => 'inexistente@example.test',
            'password' => 'senha-incorreta',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', $dados)
                ->assertUnauthorized();
        }

        $this->postJson('/api/login', $dados)
            ->assertStatus(429);
    }

    public function test_cadastro_bloqueia_apos_tres_tentativas(): void
    {
        $this->withServerVariables([
            'REMOTE_ADDR' => '192.0.2.82',
        ]);

        $dadosInvalidos = [
            'email' => 'invalido',
        ];

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/register', $dadosInvalidos)
                ->assertUnprocessable();
        }

        $this->postJson('/api/register', $dadosInvalidos)
            ->assertStatus(429);
    }

    public function test_login_nao_expoe_dados_administrativos(): void
    {
        $this->criarVeterinario();

        $this->postJson('/api/login', [
            'email' => 'ana.security@example.test',
            'password' => 'SenhaForte123!',
        ])
            ->assertOk()
            ->assertJsonStructure([
                'token',
                'veterinario' => [
                    'id',
                    'nome',
                    'email',
                    'status_crmv',
                ],
            ])
            ->assertJsonMissingPath('veterinario.password')
            ->assertJsonMissingPath('veterinario.crmv_verificado_por')
            ->assertJsonMissingPath('veterinario.fonte_verificacao');
    }

    public function test_token_de_login_tem_validade_definida(): void
    {
        $vet = $this->criarVeterinario();

        $this->postJson('/api/login', [
            'email' => 'ana.security@example.test',
            'password' => 'SenhaForte123!',
        ])->assertOk();

        $token = $vet->tokens()->latest('id')->first();

        $this->assertNotNull($token);
        $this->assertNotNull($token->expires_at);

        $this->assertTrue(
            $token->expires_at->between(
                now()->addHours(7),
                now()->addHours(9)
            )
        );
    }

    public function test_token_expirado_nao_acessa_sessao(): void
    {
        $vet = $this->criarVeterinario();

        $token = $vet->createToken(
            'token-expirado',
            ['*'],
            now()->subMinute()
        )->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature;

use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfessionalSessionTest extends TestCase
{
    use RefreshDatabase;

    // CT-001: visitante não consulta sessão.
    public function test_visitante_nao_acessa_sessao_profissional(): void
    {
        $this->getJson('/api/me')
            ->assertUnauthorized();
    }

    // CT-002: token inválido não autentica.
    public function test_token_invalido_nao_autentica(): void
    {
        $this->withToken('token-invalido')
            ->getJson('/api/me')
            ->assertUnauthorized();
    }

    // CT-003: veterinário pendente pode consultar
    // sua situação sem acessar recursos profissionais.
    public function test_pendente_consulta_status_da_conta(): void
    {
        $vet = $this->criarVeterinario('PENDENTE');

        $token = $vet
            ->createToken('teste-sessao')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.id',
                $vet->id
            )
            ->assertJsonPath(
                'veterinario.status_crmv',
                Veterinario::CRMV_PENDENTE
            )
            ->assertJsonPath(
                'veterinario.ativo',
                true
            );
    }

    // CT-004: o status deve refletir uma
    // aprovação feita depois do login.
    public function test_status_atualiza_apos_aprovacao(): void
    {
        $vet = $this->criarVeterinario('APROVACAO');

        $token = $vet
            ->createToken('teste-sessao')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.status_crmv',
                'pendente'
            );

        // Simula uma decisão já registrada no banco.
        $vet->status_crmv = Veterinario::CRMV_APROVADO;
        $vet->save();

        $this->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.status_crmv',
                'aprovado'
            );
    }

    // CT-005: conta rejeitada recebe a
    // justificativa registrada.
    public function test_rejeitado_visualiza_motivo(): void
    {
        $vet = $this->criarVeterinario('REJEITADO');

        $vet->status_crmv =
            Veterinario::CRMV_REJEITADO;

        $vet->motivo_rejeicao_crmv =
            'Registro não localizado na consulta oficial.';

        $vet->save();

        $token = $vet
            ->createToken('teste-sessao')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.status_crmv',
                'rejeitado'
            )
            ->assertJsonPath(
                'veterinario.motivo_rejeicao_crmv',
                'Registro não localizado na consulta oficial.'
            );
    }

    // CT-006: a API informa quando uma
    // conta foi desativada.
    public function test_conta_inativa_e_identificada(): void
    {
        $vet = $this->criarVeterinario('INATIVO');

        $vet->ativo = false;
        $vet->save();

        $token = $vet
            ->createToken('teste-sessao')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.ativo',
                false
            );
    }

    // CT-007: não expor senha nem
    // informações administrativas desnecessárias.
    public function test_sessao_nao_expoe_dados_sensiveis(): void
    {
        $vet = $this->criarVeterinario('PRIVACIDADE');

        $token = $vet
            ->createToken('teste-sessao')
            ->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonMissingPath(
                'veterinario.password'
            )
            ->assertJsonMissingPath(
                'veterinario.remember_token'
            )
            ->assertJsonMissingPath(
                'veterinario.crmv_verificado_por'
            )
            ->assertJsonMissingPath(
                'veterinario.fonte_verificacao'
            );
    }

    private function criarVeterinario(
        string $identificador
    ): Veterinario {
        $vet = Veterinario::create([
            'nome' => "Veterinario {$identificador}",
            'email' =>
                "vet." . strtolower($identificador) .
                "@example.test",
            'password' => 'SenhaForte123!',
            'crmv' => "TESTE-SESSION-{$identificador}",
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);

        $vet->status_crmv =
            Veterinario::CRMV_PENDENTE;

        $vet->ativo = true;
        $vet->save();

        return $vet;
    }
}

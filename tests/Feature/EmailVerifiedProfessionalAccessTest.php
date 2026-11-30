<?php

namespace Tests\Feature;

use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmailVerifiedProfessionalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_crmv_aprovado_sem_email_confirmado_nao_acessa_area_profissional(): void
    {
        // Criar veterinário fictício.
        $veterinario = Veterinario::create([
            'nome' => 'Camila Teste QA',
            'email' => 'camila.qa@example.test',
            'password' => 'SenhaSegura123!',
            'crmv' => 'TESTE-EMAIL-003',
            'cidade' => 'Belo Horizonte',
            'uf' => 'MG',
        ]);

        // Simular CRMV aprovado.
        // O e-mail permanece sem confirmação.
        $veterinario->forceFill([
            'ativo' => true,
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'fonte_verificacao' => 'Teste automatizado',
            'crmv_verificado_em' => now(),
            'email_verified_at' => null,
        ])->save();

        // Gerar token de autenticação.
        $token = $veterinario
            ->createToken('teste-email-obrigatorio')
            ->plainTextToken;

        // A sessão deve continuar disponível
        // para o veterinário confirmar o e-mail.
        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath(
                'veterinario.email_verified_at',
                null
            );

        // Mas os recursos profissionais
        // devem continuar bloqueados.
        $this->getJson('/api/tutores')
            ->assertForbidden();
    }
}

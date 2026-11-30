<?php

namespace Tests\Feature;

use App\Mail\CodigoVetflowMail;
use App\Models\Veterinario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class CodigoEmailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
    }

    public function test_visitante_nao_solicita_verificacao(): void
    {
        $this->postJson('/api/email/verificacao/enviar')
            ->assertUnauthorized();

        Mail::assertNothingSent();
    }

    public function test_envia_codigo_sem_salvar_texto_puro(): void
    {
        $vet = $this->criarVeterinario('ENVIO');
        $this->autenticar($vet);

        $this->postJson('/api/email/verificacao/enviar')
            ->assertOk();

        $codigo = $this->codigoEnviado($vet);

        $registro = DB::table('veterinario_codigos_email')
            ->where('veterinario_id', $vet->id)
            ->where('finalidade', 'verificacao')
            ->first();

        $this->assertNotNull($registro);
        $this->assertMatchesRegularExpression(
            '/^\d{6}$/',
            $codigo
        );
        $this->assertNotEquals(
            $codigo,
            $registro->codigo_hash
        );
    }

    public function test_codigo_correto_confirma_email(): void
    {
        $vet = $this->criarVeterinario('CONFIRMA');
        $this->autenticar($vet);

        $this->postJson('/api/email/verificacao/enviar')
            ->assertOk();

        $codigo = $this->codigoEnviado($vet);

        $this->postJson('/api/email/verificacao/confirmar', [
            'codigo' => $codigo,
        ])
            ->assertOk()
            ->assertJsonPath('email_verificado', true);

        $this->assertNotNull(
            $vet->fresh()->email_verified_at
        );

        $this->assertDatabaseMissing(
            'veterinario_codigos_email',
            [
                'veterinario_id' => $vet->id,
                'finalidade' => 'verificacao',
            ]
        );

        // O código já foi utilizado.
        $this->postJson('/api/email/verificacao/confirmar', [
            'codigo' => $codigo,
        ])->assertStatus(409);
    }

    public function test_codigo_incorreto_e_expirado_falha(): void
    {
        $vet = $this->criarVeterinario('EXPIRA');
        $this->autenticar($vet);

        $this->postJson('/api/email/verificacao/enviar')
            ->assertOk();

        $codigo = $this->codigoEnviado($vet);
        $errado = $codigo === '000000'
            ? '000001'
            : '000000';

        $this->postJson('/api/email/verificacao/confirmar', [
            'codigo' => $errado,
        ])->assertUnprocessable();

        $this->travel(11)->minutes();

        $this->postJson('/api/email/verificacao/confirmar', [
            'codigo' => $codigo,
        ])->assertUnprocessable();

        $this->assertNull(
            $vet->fresh()->email_verified_at
        );
    }

    public function test_bloqueia_apos_cinco_tentativas(): void
    {
        $vet = $this->criarVeterinario('TENTATIVAS');
        $this->autenticar($vet);

        $this->postJson('/api/email/verificacao/enviar')
            ->assertOk();

        $codigo = $this->codigoEnviado($vet);
        $errado = $codigo === '000000'
            ? '000001'
            : '000000';

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/email/verificacao/confirmar', [
                'codigo' => $errado,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/email/verificacao/confirmar', [
            'codigo' => $codigo,
        ])->assertUnprocessable();

        $this->assertDatabaseMissing(
            'veterinario_codigos_email',
            [
                'veterinario_id' => $vet->id,
                'finalidade' => 'verificacao',
            ]
        );
    }

    public function test_reenvio_tem_intervalo_de_espera(): void
    {
        $vet = $this->criarVeterinario('REENVIO');
        $this->autenticar($vet);

        $this->postJson('/api/email/verificacao/enviar')
            ->assertOk();

        $this->postJson('/api/email/verificacao/enviar')
            ->assertStatus(429);

        Mail::assertSentTimes(CodigoVetflowMail::class, 1);
    }

    public function test_recuperacao_nao_revela_email_cadastrado(): void
    {
        $vet = $this->criarVeterinario('PRIVACIDADE');

        $existente = $this->postJson(
            '/api/senha/recuperacao/solicitar',
            ['email' => $vet->email]
        )->assertOk();

        $inexistente = $this->postJson(
            '/api/senha/recuperacao/solicitar',
            ['email' => 'desconhecido@example.test']
        )->assertOk();

        $this->assertSame(
            $existente->json('message'),
            $inexistente->json('message')
        );

        Mail::assertSentTimes(CodigoVetflowMail::class, 1);
    }

    public function test_redefine_senha_e_revoga_tokens(): void
    {
        $vet = $this->criarVeterinario('SENHA');

        $tokenAntigo = $vet
            ->createToken('sessao-antiga')
            ->plainTextToken;

        $this->postJson('/api/senha/recuperacao/solicitar', [
            'email' => $vet->email,
        ])->assertOk();

        $codigo = $this->codigoEnviado($vet);

        $this->postJson('/api/senha/recuperacao/redefinir', [
            'email' => $vet->email,
            'codigo' => $codigo,
            'password' => 'NovaSenhaSegura123!',
            'password_confirmation' => 'NovaSenhaSegura123!',
        ])->assertOk();

        $this->assertTrue(
            Hash::check(
                'NovaSenhaSegura123!',
                $vet->fresh()->password
            )
        );

        $this->withToken($tokenAntigo)
            ->getJson('/api/me')
            ->assertUnauthorized();

        $this->postJson('/api/login', [
            'email' => $vet->email,
            'password' => 'NovaSenhaSegura123!',
        ])->assertOk();
    }

    public function test_codigo_expirado_nao_redefine_senha(): void
    {
        $vet = $this->criarVeterinario('RESETEXP');

        $this->postJson('/api/senha/recuperacao/solicitar', [
            'email' => $vet->email,
        ])->assertOk();

        $codigo = $this->codigoEnviado($vet);

        $this->travel(11)->minutes();

        $this->postJson('/api/senha/recuperacao/redefinir', [
            'email' => $vet->email,
            'codigo' => $codigo,
            'password' => 'NovaSenhaSegura123!',
            'password_confirmation' => 'NovaSenhaSegura123!',
        ])->assertUnprocessable();

        $this->assertTrue(
            Hash::check(
                'SenhaAntiga123!',
                $vet->fresh()->password
            )
        );
    }

    private function criarVeterinario(string $identificador): Veterinario
    {
        return Veterinario::create([
            'nome' => 'Veterinario ' . $identificador,
            'email' =>
                'vet.' . strtolower($identificador) .
                '@example.test',
            'password' => Hash::make('SenhaAntiga123!'),
            'crmv' => 'TESTE-EMAIL-' . $identificador,
            'cidade' => 'Ibirite',
            'uf' => 'MG',
        ]);
    }

    private function autenticar(Veterinario $vet): void
    {
        $token = $vet->createToken('teste-email')
            ->plainTextToken;

        $this->withToken($token);
    }

    private function codigoEnviado(Veterinario $vet): string
    {
        $codigo = '';

        Mail::assertSent(
            CodigoVetflowMail::class,
            function (CodigoVetflowMail $mail) use (
                $vet,
                &$codigo
            ) {
                $codigo = $mail->codigo;

                return $mail->hasTo($vet->email);
            }
        );

        return $codigo;
    }
}

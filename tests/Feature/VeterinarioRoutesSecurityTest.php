<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class VeterinarioRoutesSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_rotas_desnecessarias_nao_estao_registradas(): void
    {
        $rotasProibidas = [
            'veterinarios.store',
            'veterinarios.show',
            'veterinarios.update',
            'veterinarios.destroy',
        ];

        foreach ($rotasProibidas as $nome) {
            $this->assertFalse(
                Route::has($nome),
                "A rota {$nome} nao deveria existir."
            );
        }
    }

    public function test_busca_publica_continua_funcionando(): void
    {
        $this->getJson(
            '/api/veterinarios/buscar?cidade=Ibirite&uf=MG'
        )
            ->assertOk()
            ->assertJsonStructure(['data']);
    }

    public function test_listagem_profissional_continua_protegida(): void
    {
        $this->assertTrue(
            Route::has('veterinarios.index')
        );

        $this->getJson(
            '/api/veterinarios?cidade=Ibirite&uf=MG'
        )->assertUnauthorized();
    }
}

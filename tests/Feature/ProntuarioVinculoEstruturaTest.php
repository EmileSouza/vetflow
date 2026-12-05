<?php

namespace Tests\Feature;

use App\Models\Agendamento;
use App\Models\Pet;
use App\Models\Prontuario;
use App\Models\Tutor;
use App\Models\Veterinario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProntuarioVinculoEstruturaTest extends TestCase
{
    use RefreshDatabase;

    // CT-VINC-001
    // Vincular prontuario sem concluir o agendamento.
    public function test_prontuario_rascunho_vinculado_a_agendamento(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario();

        $prontuario = new Prontuario([
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'data_consulta' => now(),
            'status' => 'rascunho',
            'motivo' => 'Consulta de rotina',
        ]);

        $prontuario->veterinario_id = $vet->id;
        $prontuario->save();

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuario->id,
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'status' => 'rascunho',
        ]);

        $this->assertEquals(
            $agendamento->id,
            $prontuario->agendamento->id
        );

        $this->assertEquals(
            $prontuario->id,
            $agendamento->fresh()->prontuario->id
        );

        // Salvar rascunho nao pode alterar a Agenda.
        $this->assertDatabaseHas('agendamentos', [
            'id' => $agendamento->id,
            'status' => 'confirmado',
        ]);
    }

    // CT-VINC-002
    // Preservar o funcionamento dos prontuarios antigos.
    public function test_prontuario_sem_agendamento_continua_permitido(): void
    {
        [$vet, $pet] = $this->prepararCenario();

        $prontuario = new Prontuario([
            'pet_id' => $pet->id,
            'data_consulta' => now(),
            'motivo' => 'Atendimento sem agendamento',
        ]);

        $prontuario->veterinario_id = $vet->id;
        $prontuario->save();

        $this->assertDatabaseHas('prontuarios', [
            'id' => $prontuario->id,
            'agendamento_id' => null,
            'status' => 'finalizado',
        ]);

        $this->assertNull(
            $prontuario->agendamento
        );
    }

    // CT-VINC-003
    // Impedir dois prontuarios para o mesmo agendamento.
    public function test_nao_permite_prontuarios_duplicados_no_agendamento(): void
    {
        [$vet, $pet, $agendamento] = $this->prepararCenario();

        $primeiro = new Prontuario([
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'data_consulta' => now(),
            'status' => 'rascunho',
            'motivo' => 'Primeiro registro',
        ]);

        $primeiro->veterinario_id = $vet->id;
        $primeiro->save();

        $this->expectException(QueryException::class);

        $duplicado = new Prontuario([
            'pet_id' => $pet->id,
            'agendamento_id' => $agendamento->id,
            'data_consulta' => now(),
            'status' => 'rascunho',
            'motivo' => 'Registro duplicado',
        ]);

        $duplicado->veterinario_id = $vet->id;
        $duplicado->save();
    }

    private function prepararCenario(): array
    {
        $vet = Veterinario::create([
            'nome' => 'Dr. Carlos',
            'email' => 'carlos@vet.com',
            'password' => 'senha123',
            'crmv' => 'CRMV-123',
        ]);

        $vet->forceFill([
            'status_crmv' => Veterinario::CRMV_APROVADO,
            'metodo_verificacao' => 'manual',
            'ativo' => true,
            'email_verified_at' => now(),
        ])->save();

        $tutor = Tutor::create([
            'nome' => 'Mariana Teste',
            'cpf' => '529.982.247-25',
            'telefone' => '31999999999',
            'email' => 'mariana@example.test',
            'endereco' => 'Rua de Teste',
        ]);

        $tutor->veterinario_id = $vet->id;
        $tutor->save();

        $pet = Pet::create([
            'nome' => 'Thor',
            'especie' => 'Cachorro',
            'tutor_id' => $tutor->id,
        ]);

        $agendamento = Agendamento::create([
            'veterinario_id' => $vet->id,
            'pet_id' => $pet->id,
            'data_hora' => now()
                ->addDays(7)
                ->setTime(14, 0, 0)
                ->format('Y-m-d H:i:s'),
            'status' => 'confirmado',
            'tipo' => 'Consulta',
        ]);

        return [$vet, $pet, $agendamento];
    }
}

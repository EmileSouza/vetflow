<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Consultas canceladas recebem NULL na coluna gerada.
        // Os demais status continuam reservando o horario.
        DB::statement("
            ALTER TABLE agendamentos
            ADD COLUMN horario_reservado DATETIME
            GENERATED ALWAYS AS (
                CASE
                    WHEN status = 'cancelado' THEN NULL
                    ELSE data_hora
                END
            ) STORED,
            ADD UNIQUE INDEX agendamentos_horario_reservado_unique (
                veterinario_id,
                horario_reservado
            )
        ");

        // Remove a restricao antiga somente depois
        // de criar a nova protecao contra duplicidades.
        DB::statement("
            ALTER TABLE agendamentos
            DROP INDEX agendamentos_veterinario_id_data_hora_unique
        ");
    }

    public function down(): void
    {
        // Verifica se existem registros que impediriam
        // a restauracao do indice antigo.
        $duplicados = DB::table('agendamentos')
            ->select('veterinario_id', 'data_hora')
            ->groupBy('veterinario_id', 'data_hora')
            ->havingRaw('COUNT(*) > 1')
            ->first();

        if ($duplicados !== null) {
            throw new \RuntimeException(
                'Nao foi possivel reverter a migration: '
                . 'existem agendamentos com horarios reutilizados. '
                . 'Nenhum registro foi excluido.'
            );
        }

        // Restaura a protecao antiga antes de remover a nova.
        DB::statement("
            ALTER TABLE agendamentos
            ADD UNIQUE INDEX agendamentos_veterinario_id_data_hora_unique (
                veterinario_id,
                data_hora
            )
        ");

        DB::statement("
            ALTER TABLE agendamentos
            DROP INDEX agendamentos_horario_reservado_unique,
            DROP COLUMN horario_reservado
        ");
    }
};

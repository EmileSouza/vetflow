<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Remove o índice antigo baseado no nome
        // do veterinário e no horário.
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->dropUnique(
                'agendamentos_veterinario_data_hora_unique'
            );
        });

        // O índice baseado em veterinario_id e data_hora
        // permanece responsável por impedir conflitos
        // para o mesmo veterinário.
    }

    public function down(): void
    {
        // Restaura exatamente o índice removido no up().
        // Pode falhar se os dados atuais violarem
        // a antiga restrição.
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->unique(
                ['veterinario', 'data_hora'],
                'agendamentos_veterinario_data_hora_unique'
            );
        });
    }
};

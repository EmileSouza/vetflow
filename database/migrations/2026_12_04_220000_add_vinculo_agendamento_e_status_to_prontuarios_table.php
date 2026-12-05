<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('prontuarios', function (Blueprint $table) {
            // Permite vincular um prontuario a um agendamento.
            // Continua opcional para atendimentos sem agendamento.
            $table->foreignId('agendamento_id')
                ->nullable()
                ->after('pet_id')
                ->constrained('agendamentos')
                ->restrictOnDelete();

            // Um agendamento pode ter apenas um prontuario.
            // MySQL permite varios valores NULL no indice unico.
            $table->unique(
                'agendamento_id',
                'prontuarios_agendamento_unique'
            );

            // Mantem prontuarios antigos como finalizados.
            $table->string('status', 20)
                ->default('finalizado')
                ->after('data_consulta');
        });
    }

    public function down(): void
    {
        Schema::table('prontuarios', function (Blueprint $table) {
            $table->dropUnique(
                'prontuarios_agendamento_unique'
            );

            $table->dropConstrainedForeignId(
                'agendamento_id'
            );

            $table->dropColumn('status');
        });
    }
};

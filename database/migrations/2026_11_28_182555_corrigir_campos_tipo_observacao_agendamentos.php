<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Corrige os campos que ficaram ausentes
     * na tabela agendamentos.
     *
     * Preserva todos os registros existentes.
     */
    public function up(): void
    {
        $faltaTipo = ! Schema::hasColumn(
            'agendamentos',
            'tipo'
        );

        $faltaObservacao = ! Schema::hasColumn(
            'agendamentos',
            'observacao'
        );

        // Se ambos já existirem, não altera nada.
        if (! $faltaTipo && ! $faltaObservacao) {
            return;
        }

        Schema::table(
            'agendamentos',
            function (Blueprint $table) use (
                $faltaTipo,
                $faltaObservacao
            ) {
                if ($faltaTipo) {
                    $table->string('tipo', 50)
                        ->default('Consulta');
                }

                if ($faltaObservacao) {
                    $table->text('observacao')
                        ->nullable();
                }
            }
        );
    }

    /**
     * Reverte apenas os campos desta correção.
     *
     * Não executar rollback sem avaliar
     * os agendamentos já cadastrados.
     */
    public function down(): void
    {
        $temTipo = Schema::hasColumn(
            'agendamentos',
            'tipo'
        );

        $temObservacao = Schema::hasColumn(
            'agendamentos',
            'observacao'
        );

        if (! $temTipo && ! $temObservacao) {
            return;
        }

        Schema::table(
            'agendamentos',
            function (Blueprint $table) use (
                $temTipo,
                $temObservacao
            ) {
                if ($temTipo) {
                    $table->dropColumn('tipo');
                }

                if ($temObservacao) {
                    $table->dropColumn('observacao');
                }
            }
        );
    }
};

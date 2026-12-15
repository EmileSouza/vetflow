<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Duracao padrao para novos e antigos profissionais.
        Schema::table('veterinarios', function (Blueprint $table) {
            $table->unsignedSmallInteger('duracao_consulta_minutos')
                ->default(30);
        });

        // Periodos recorrentes de atendimento.
        Schema::create('veterinario_horarios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('veterinario_id')
                ->constrained('veterinarios')
                ->cascadeOnDelete();

            // 0 = domingo, 1 = segunda, ... 6 = sabado.
            $table->unsignedTinyInteger('dia_semana');

            $table->time('hora_inicio');
            $table->time('hora_fim');

            $table->timestamps();

            $table->index(
                ['veterinario_id', 'dia_semana'],
                'vet_horarios_dia_idx'
            );

            $table->unique(
                [
                    'veterinario_id',
                    'dia_semana',
                    'hora_inicio',
                    'hora_fim',
                ],
                'vet_horarios_periodo_unique'
            );
        });

        // Ferias, folgas e bloqueios pontuais.
        Schema::create('veterinario_bloqueios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('veterinario_id')
                ->constrained('veterinarios')
                ->cascadeOnDelete();

            $table->dateTime('inicio_em');
            $table->dateTime('fim_em');

            $table->string('motivo', 255)->nullable();

            $table->timestamps();

            $table->index(
                ['veterinario_id', 'inicio_em', 'fim_em'],
                'vet_bloqueios_periodo_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veterinario_bloqueios');
        Schema::dropIfExists('veterinario_horarios');

        Schema::table('veterinarios', function (Blueprint $table) {
            $table->dropColumn('duracao_consulta_minutos');
        });
    }
};

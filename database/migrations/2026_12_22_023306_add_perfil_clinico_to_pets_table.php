<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->string('sexo', 10)->nullable();

            $table->boolean('castrado')->nullable();

            $table->decimal('peso_inicial_kg', 5, 2)->nullable();
            $table->date('peso_inicial_data')->nullable();

            $table->text('alergias')->nullable();
            $table->text('contraindicacoes')->nullable();
            $table->text('restricoes_clinicas')->nullable();

            $table->text('doencas_cronicas')->nullable();
            $table->text('medicamentos_em_uso')->nullable();
            $table->text('historico_cirurgico')->nullable();

            $table->text('observacoes_clinicas')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pets', function (Blueprint $table) {
            $table->dropColumn([
                'sexo',
                'castrado',
                'peso_inicial_kg',
                'peso_inicial_data',
                'alergias',
                'contraindicacoes',
                'restricoes_clinicas',
                'doencas_cronicas',
                'medicamentos_em_uso',
                'historico_cirurgico',
                'observacoes_clinicas',
            ]);
        });
    }
};
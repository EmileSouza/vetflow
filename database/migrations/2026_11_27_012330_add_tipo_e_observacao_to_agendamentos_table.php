<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prontuarios', function (Blueprint $table) {
            $table->id();

            $table->foreignId('veterinario_id')
                ->constrained('veterinarios')
                ->restrictOnDelete();

            $table->foreignId('pet_id')
                ->constrained('pets')
                ->restrictOnDelete();

            $table->dateTime('data_consulta');

            $table->string('motivo', 255);

            $table->text('observacoes')
                ->nullable();

            $table->decimal('peso_kg', 5, 2)
                ->nullable();

            $table->decimal('temperatura_c', 4, 1)
                ->nullable();

            $table->text('prescricao')
                ->nullable();

            $table->timestamps();

            $table->index([
                'veterinario_id',
                'data_consulta',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prontuarios');
    }
};

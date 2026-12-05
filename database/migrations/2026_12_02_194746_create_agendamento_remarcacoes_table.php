<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agendamento_remarcacoes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('agendamento_id')
                ->constrained('agendamentos')
                ->restrictOnDelete();

            $table->foreignId('veterinario_id')
                ->constrained('veterinarios')
                ->restrictOnDelete();

            $table->dateTime('data_hora_anterior');
            $table->dateTime('data_hora_nova');
            $table->string('motivo', 500);

            $table->timestamps();

            $table->index(['agendamento_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agendamento_remarcacoes');
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Identifica a qual veterinário cada tutor pertence.
        // Registros antigos permanecem sem responsável atribuído.
        Schema::table('tutores', function (Blueprint $table) {
            $table->foreignId('veterinario_id')
                ->nullable()
                ->constrained('veterinarios')
                ->nullOnDelete();
        });

        // O mesmo CPF ou e-mail poderá existir nas
        // carteiras de veterinários diferentes.
        // Dentro da carteira de um veterinário,
        // CPF e e-mail continuam únicos.
        Schema::table('tutores', function (Blueprint $table) {
            $table->dropUnique('tutores_cpf_unique');
            $table->dropUnique('tutores_email_unique');

            $table->unique(
                ['veterinario_id', 'cpf'],
                'tutores_vet_cpf_unique'
            );

            $table->unique(
                ['veterinario_id', 'email'],
                'tutores_vet_email_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('tutores', function (Blueprint $table) {
            $table->dropUnique('tutores_vet_cpf_unique');
            $table->dropUnique('tutores_vet_email_unique');

            // Pode falhar caso profissionais diferentes
            // tenham cadastrado o mesmo CPF ou e-mail.
            $table->unique('cpf', 'tutores_cpf_unique');
            $table->unique('email', 'tutores_email_unique');
        });

        Schema::table('tutores', function (Blueprint $table) {
            $table->dropConstrainedForeignId('veterinario_id');
        });
    }
};

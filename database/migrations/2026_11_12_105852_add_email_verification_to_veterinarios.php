<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('veterinarios', function (Blueprint $table) {
            $table->timestamp('email_verified_at')
                ->nullable()
                ->after('email');
        });

        Schema::create('veterinario_codigos_email', function (Blueprint $table) {
            $table->id();

            $table->foreignId('veterinario_id')
                ->constrained('veterinarios')
                ->cascadeOnDelete();

            $table->string('finalidade', 20);
            $table->string('codigo_hash', 64);
            $table->unsignedTinyInteger('tentativas')->default(0);
            $table->timestamp('expires_at');

            $table->timestamps();

            $table->unique(
                ['veterinario_id', 'finalidade'],
                'vet_email_codigo_unico'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('veterinario_codigos_email');

        Schema::table('veterinarios', function (Blueprint $table) {
            $table->dropColumn('email_verified_at');
        });
    }
};

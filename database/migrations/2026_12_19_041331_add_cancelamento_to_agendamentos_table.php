<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->string('motivo_cancelamento', 500)
                ->nullable();

            $table->dateTime('cancelado_em')
                ->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('agendamentos', function (Blueprint $table) {
            $table->dropColumn([
                'motivo_cancelamento',
                'cancelado_em',
            ]);
        });
    }
};
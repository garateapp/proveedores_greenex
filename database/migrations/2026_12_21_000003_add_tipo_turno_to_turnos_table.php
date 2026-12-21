<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('turnos', function (Blueprint $table): void {
            $table->string('tipo_turno')->default('diurno')->after('hora_fin');
            $table->index(['fecha', 'tipo_turno']);
        });
    }

    public function down(): void
    {
        Schema::table('turnos', function (Blueprint $table): void {
            $table->dropIndex(['fecha', 'tipo_turno']);
            $table->dropColumn('tipo_turno');
        });
    }
};

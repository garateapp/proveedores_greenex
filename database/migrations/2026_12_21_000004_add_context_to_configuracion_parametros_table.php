<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configuracion_parametros', function (Blueprint $table): void {
            $table->dropUnique(['clave']);
            $table->foreignId('contratista_id')->nullable()->constrained('contratistas')->after('clave');
            $table->foreignId('ubicacion_id')->nullable()->constrained('ubicaciones')->after('contratista_id');
            $table->string('turno_tipo')->nullable()->after('ubicacion_id');
            $table->index(['clave', 'vigente_desde', 'vigente_hasta'], 'cp_vigencia_idx');
            $table->index(['contratista_id', 'ubicacion_id', 'turno_tipo'], 'cp_ctx_idx');
        });
    }

    public function down(): void
    {
        Schema::table('configuracion_parametros', function (Blueprint $table): void {
            $table->unique(['clave']);
            $table->dropIndex('cp_vigencia_idx');
            $table->dropIndex('cp_ctx_idx');
            $table->dropColumn(['contratista_id', 'ubicacion_id', 'turno_tipo']);
        });
    }
};

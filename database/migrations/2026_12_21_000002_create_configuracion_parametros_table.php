<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configuracion_parametros', function (Blueprint $table) {
            $table->id();
            $table->string('clave')->unique();
            $table->decimal('valor', 15, 2);
            $table->string('descripcion');
            $table->date('vigente_desde')->nullable();
            $table->date('vigente_hasta')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('clave');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracion_parametros');
    }
};

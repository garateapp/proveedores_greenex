<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salida_plantas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarjeta_qr_id')->constrained('tarjetas_qr')->cascadeOnDelete();
            $table->string('codigo_qr');
            $table->dateTime('marcado_en');
            $table->timestamps();

            $table->index(['codigo_qr', 'marcado_en']);
            $table->index(['tarjeta_qr_id', 'marcado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('salida_plantas');
    }
};

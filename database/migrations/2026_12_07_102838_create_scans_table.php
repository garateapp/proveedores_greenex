<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('scans', function (Blueprint $table) {
            $table->id();
            $table->string('qr_data');
            $table->enum('direction', ['entrada', 'salida'])->default('salida');
            $table->foreignId('filter_id')->constrained()->onDelete('restrict');
            $table->string('filter_name');
            $table->timestamp('scanned_at');
            $table->string('source_ip')->nullable();
            $table->string('device_id')->nullable();
            $table->timestamps();

            $table->index(['filter_id', 'scanned_at']);
            $table->index(['qr_data', 'scanned_at']);
            $table->index(['direction', 'scanned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('scans');
    }
};

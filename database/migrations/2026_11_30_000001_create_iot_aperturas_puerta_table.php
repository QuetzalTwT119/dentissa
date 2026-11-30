<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_aperturas_puerta', function (Blueprint $table) {
            $table->id();
            $table->enum('origen', ['QR_PACIENTE', 'QR_STAFF', 'APP_MANUAL'])->index();
            $table->string('codigo_qr', 120)->nullable();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nombre_mostrar', 120);
            $table->timestamp('abierta_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_aperturas_puerta');
    }
};
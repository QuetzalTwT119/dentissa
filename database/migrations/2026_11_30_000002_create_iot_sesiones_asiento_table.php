<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_sesiones_asiento', function (Blueprint $table) {
            $table->id();
            $table->unsignedTinyInteger('asiento_numero')->index();
            $table->enum('hilera', ['IZQUIERDA', 'DERECHA'])->index();
            $table->foreignId('apertura_puerta_id')
                ->nullable()
                ->constrained('iot_aperturas_puerta')
                ->nullOnDelete();
            $table->timestamp('ocupado_desde')->useCurrent()->index();
            $table->timestamp('ocupado_hasta')->nullable();
            $table->unsignedInteger('duracion_segundos')->default(0);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_sesiones_asiento');
    }
};
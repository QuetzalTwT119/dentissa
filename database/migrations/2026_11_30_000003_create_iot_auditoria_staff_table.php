<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('iot_auditoria_staff', function (Blueprint $table) {
            $table->id();
            $table->foreignId('usuario_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('usuario_nombre', 120);
            $table->string('rol_etiqueta', 60)->nullable();
            $table->enum('categoria', ['QR_PACIENTE', 'QR_STAFF', 'APP_MANUAL', 'SENSORES'])->index();
            $table->enum('origen', ['AUTOMATICO', 'MANUAL']);
            $table->string('dispositivo', 80);
            $table->string('accion', 180);
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('iot_auditoria_staff');
    }
};
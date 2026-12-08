<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Bitácora de seguridad: accesos, fallos, bloqueos, recuperación de contraseña y accesos denegados.
 * Alimenta la pantalla de monitoreo del gerente; también se escribe en storage/logs/seguridad-*.log.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos_seguridad', function (Blueprint $table) {
            $table->id('id_evento');
            $table->string('tipo', 40);
            $table->foreignId('id_usuario')->nullable()->constrained('usuarios', 'id_usuario')->nullOnDelete();
            $table->string('identificador', 180)->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('agente', 255)->nullable();
            $table->json('detalle')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['tipo', 'created_at']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('eventos_seguridad');
    }
};

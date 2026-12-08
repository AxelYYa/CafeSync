<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Apertura y cierre de caja como registro de lo que entra y sale (no se conecta con un cajón físico).
 * Cada pago queda ligado a la sesión de caja abierta en que se cobró.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesiones_caja', function (Blueprint $table) {
            $table->id('id_sesion_caja');
            $table->foreignId('id_usuario_apertura')->constrained('usuarios', 'id_usuario');
            $table->dateTime('abierta_en');
            $table->decimal('monto_inicial', 10, 2);
            $table->foreignId('id_usuario_cierre')->nullable()->constrained('usuarios', 'id_usuario');
            $table->dateTime('cerrada_en')->nullable();
            $table->decimal('efectivo_esperado', 10, 2)->nullable();
            $table->decimal('efectivo_contado', 10, 2)->nullable();
            $table->decimal('diferencia', 10, 2)->nullable();
            $table->decimal('total_tarjeta', 10, 2)->nullable();
            $table->string('nota_cierre', 500)->nullable();
            $table->timestamps();

            $table->index('cerrada_en');
        });

        Schema::create('movimientos_caja', function (Blueprint $table) {
            $table->id('id_movimiento_caja');
            $table->foreignId('id_sesion_caja')->constrained('sesiones_caja', 'id_sesion_caja');
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
            $table->string('tipo', 10);
            $table->decimal('monto', 10, 2);
            $table->string('motivo', 255);
            $table->timestamps();
        });

        Schema::table('pagos', function (Blueprint $table) {
            $table->foreignId('id_sesion_caja')->nullable()->after('id_usuario')->constrained('sesiones_caja', 'id_sesion_caja');
        });
    }

    public function down(): void
    {
        Schema::table('pagos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_sesion_caja');
        });

        Schema::dropIfExists('movimientos_caja');
        Schema::dropIfExists('sesiones_caja');
    }
};

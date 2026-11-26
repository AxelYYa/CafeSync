<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ordenes', function (Blueprint $table) {
            $table->dateTime('pagada_en')->nullable()->after('nota');
            $table->index('pagada_en');
        });

        Schema::table('detalle_ordenes', function (Blueprint $table) {
            $table->foreignId('id_detalle_padre')->nullable()->after('id_orden')->constrained('detalle_ordenes', 'id_detalle_orden')->cascadeOnDelete();
            $table->foreignId('id_presentacion')->nullable()->after('id_producto')->constrained('presentaciones', 'id_presentacion');
            $table->foreignId('id_componente_combo')->nullable()->after('id_presentacion')->constrained('plantilla_combo_componentes', 'id_componente');
            $table->string('nombre_presentacion_snapshot', 40)->nullable()->after('nombre_producto_snapshot');
            $table->decimal('precio_extras', 10, 2)->default(0)->after('precio_unitario');
            $table->string('comentario', 255)->nullable()->after('subtotal');
        });

        Schema::create('detalle_orden_modificadores', function (Blueprint $table) {
            $table->id('id_detalle_modificador');
            $table->foreignId('id_detalle_orden')->constrained('detalle_ordenes', 'id_detalle_orden')->cascadeOnDelete();
            $table->foreignId('id_opcion')->nullable()->constrained('opciones_modificador', 'id_opcion');
            $table->foreignId('id_ingrediente')->nullable()->constrained('ingredientes', 'id_ingrediente');
            $table->string('accion', 15);
            $table->string('grupo_snapshot', 80)->nullable();
            $table->string('nombre_snapshot', 120);
            $table->unsignedSmallInteger('cantidad')->default(1);
            $table->decimal('precio_unitario', 10, 2)->default(0);
            $table->decimal('subtotal', 10, 2)->default(0);
            $table->timestamps();

            $table->index(['id_detalle_orden', 'accion']);
        });

        Schema::create('pagos', function (Blueprint $table) {
            $table->id('id_pago');
            $table->foreignId('id_orden')->unique()->constrained('ordenes', 'id_orden');
            $table->foreignId('id_usuario')->constrained('usuarios', 'id_usuario');
            $table->string('metodo', 15);
            $table->decimal('monto', 10, 2);
            $table->decimal('monto_recibido', 10, 2)->nullable();
            $table->decimal('cambio', 10, 2)->nullable();
            $table->string('referencia', 40)->nullable();
            $table->char('ultimos_digitos', 4)->nullable();
            $table->string('estado', 15)->default('aprobado');
            $table->dateTime('pagado_en');
            $table->dateTime('reembolsado_en')->nullable();
            $table->foreignId('id_usuario_reembolso')->nullable()->constrained('usuarios', 'id_usuario');
            $table->string('motivo_reembolso', 255)->nullable();
            $table->timestamps();

            $table->index(['estado', 'pagado_en']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pagos');
        Schema::dropIfExists('detalle_orden_modificadores');

        Schema::table('detalle_ordenes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_componente_combo');
            $table->dropConstrainedForeignId('id_presentacion');
            $table->dropConstrainedForeignId('id_detalle_padre');
            $table->dropColumn(['nombre_presentacion_snapshot', 'precio_extras', 'comentario']);
        });

        Schema::table('ordenes', function (Blueprint $table) {
            $table->dropIndex(['pagada_en']);
            $table->dropColumn('pagada_en');
        });
    }
};

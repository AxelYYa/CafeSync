<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->foreignId('id_categoria')->nullable()->after('id_estacion')->constrained('categorias', 'id_categoria');
            $table->string('slug', 140)->nullable()->unique()->after('nombre');
            $table->string('tipo', 20)->default('preparado')->after('descripcion');
            $table->string('compatibilidad_leche', 20)->default('no_aplica')->after('tipo');
            $table->string('temperatura', 15)->default('ambiente')->after('compatibilidad_leche');
            $table->boolean('calentable')->default(false)->after('temperatura');
            $table->string('ilustracion', 40)->nullable()->after('calentable');
            $table->string('imagen_ruta', 255)->nullable()->after('ilustracion');
        });

        Schema::create('categoria_producto', function (Blueprint $table) {
            $table->foreignId('id_categoria')->constrained('categorias', 'id_categoria')->cascadeOnDelete();
            $table->foreignId('id_producto')->constrained('productos', 'id_producto')->cascadeOnDelete();
            $table->unsignedSmallInteger('orden')->default(0);

            $table->primary(['id_categoria', 'id_producto']);
        });

        Schema::create('presentaciones', function (Blueprint $table) {
            $table->id('id_presentacion');
            $table->foreignId('id_producto')->constrained('productos', 'id_producto');
            $table->string('nombre', 40);
            $table->string('tamano', 10)->nullable();
            $table->decimal('precio', 10, 2);
            $table->boolean('es_combo')->default(false);
            $table->unsignedSmallInteger('piezas')->nullable();
            $table->boolean('predeterminada')->default(false);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['id_producto', 'nombre']);
        });

        Schema::table('recetas', function (Blueprint $table) {
            $table->foreignId('id_presentacion')->nullable()->after('id_producto')->constrained('presentaciones', 'id_presentacion');
            $table->unique(['id_producto', 'id_presentacion', 'version'], 'recetas_producto_presentacion_version_unique');
        });

        Schema::table('recetas', function (Blueprint $table) {
            $table->dropUnique(['id_producto', 'version']);
        });
    }

    public function down(): void
    {
        Schema::table('recetas', function (Blueprint $table) {
            $table->unique(['id_producto', 'version']);
        });

        Schema::table('recetas', function (Blueprint $table) {
            $table->dropUnique('recetas_producto_presentacion_version_unique');
            $table->dropConstrainedForeignId('id_presentacion');
        });

        Schema::dropIfExists('presentaciones');
        Schema::dropIfExists('categoria_producto');

        Schema::table('productos', function (Blueprint $table) {
            $table->dropUnique(['slug']);
            $table->dropConstrainedForeignId('id_categoria');
            $table->dropColumn(['slug', 'tipo', 'compatibilidad_leche', 'temperatura', 'calentable', 'ilustracion', 'imagen_ruta']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grupos_modificadores', function (Blueprint $table) {
            $table->id('id_grupo');
            $table->string('clave', 40)->unique();
            $table->string('nombre', 80);
            $table->string('tipo', 15);
            $table->string('descripcion', 255)->nullable();
            $table->unsignedTinyInteger('min_seleccion')->default(0);
            $table->unsignedTinyInteger('max_seleccion')->nullable();
            $table->unsignedTinyInteger('max_por_opcion')->default(1);
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        Schema::create('opciones_modificador', function (Blueprint $table) {
            $table->id('id_opcion');
            $table->foreignId('id_grupo')->constrained('grupos_modificadores', 'id_grupo');
            $table->string('clave', 60);
            $table->string('nombre', 80);
            $table->decimal('precio', 10, 2)->default(0);
            $table->decimal('factor', 5, 2)->nullable();
            $table->foreignId('id_ingrediente_sustituto')->nullable()->constrained('ingredientes', 'id_ingrediente');
            $table->foreignId('id_producto')->nullable()->constrained('productos', 'id_producto');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('activa')->default(true);
            $table->timestamps();

            $table->unique(['id_grupo', 'clave']);
        });

        Schema::create('opcion_ingredientes', function (Blueprint $table) {
            $table->id('id_opcion_ingrediente');
            $table->foreignId('id_opcion')->constrained('opciones_modificador', 'id_opcion')->cascadeOnDelete();
            $table->foreignId('id_ingrediente')->constrained('ingredientes', 'id_ingrediente');
            $table->decimal('cantidad', 12, 3);
            $table->timestamps();

            $table->unique(['id_opcion', 'id_ingrediente']);
        });

        Schema::create('producto_grupo_modificador', function (Blueprint $table) {
            $table->foreignId('id_producto')->constrained('productos', 'id_producto')->cascadeOnDelete();
            $table->foreignId('id_grupo')->constrained('grupos_modificadores', 'id_grupo');
            $table->boolean('obligatorio')->default(false);
            $table->foreignId('id_opcion_predeterminada')->nullable()->constrained('opciones_modificador', 'id_opcion');
            $table->unsignedTinyInteger('max_por_opcion')->nullable();
            $table->unsignedSmallInteger('orden')->default(0);

            $table->primary(['id_producto', 'id_grupo']);
        });

        Schema::create('producto_opcion_excluida', function (Blueprint $table) {
            $table->foreignId('id_producto')->constrained('productos', 'id_producto')->cascadeOnDelete();
            $table->foreignId('id_opcion')->constrained('opciones_modificador', 'id_opcion')->cascadeOnDelete();

            $table->primary(['id_producto', 'id_opcion']);
        });

        Schema::table('detalle_recetas', function (Blueprint $table) {
            $table->boolean('removible')->default(false)->after('cantidad');
            $table->foreignId('id_grupo_sustitucion')->nullable()->after('removible')->constrained('grupos_modificadores', 'id_grupo');
            $table->unsignedSmallInteger('orden')->default(0)->after('id_grupo_sustitucion');
        });
    }

    public function down(): void
    {
        Schema::table('detalle_recetas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_grupo_sustitucion');
            $table->dropColumn(['removible', 'orden']);
        });

        Schema::dropIfExists('producto_opcion_excluida');
        Schema::dropIfExists('producto_grupo_modificador');
        Schema::dropIfExists('opcion_ingredientes');
        Schema::dropIfExists('opciones_modificador');
        Schema::dropIfExists('grupos_modificadores');
    }
};

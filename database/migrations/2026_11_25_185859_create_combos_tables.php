<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plantillas_combo', function (Blueprint $table) {
            $table->id('id_plantilla_combo');
            $table->string('nombre', 80)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('plantilla_combo_componentes', function (Blueprint $table) {
            $table->id('id_componente');
            $table->foreignId('id_plantilla_combo')->constrained('plantillas_combo', 'id_plantilla_combo')->cascadeOnDelete();
            $table->string('nombre', 60);
            $table->foreignId('id_presentacion_predeterminada');
            $table->foreign('id_presentacion_predeterminada', 'combo_componentes_presentacion_foreign')->references('id_presentacion')->on('presentaciones');
            $table->foreignId('id_categoria_sustitucion')->nullable()->constrained('categorias', 'id_categoria');
            $table->unsignedSmallInteger('orden')->default(0);
            $table->timestamps();

            $table->unique(['id_plantilla_combo', 'nombre']);
        });

        Schema::table('presentaciones', function (Blueprint $table) {
            $table->foreignId('id_plantilla_combo')->nullable()->after('es_combo')->constrained('plantillas_combo', 'id_plantilla_combo');
        });
    }

    public function down(): void
    {
        Schema::table('presentaciones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('id_plantilla_combo');
        });

        Schema::dropIfExists('plantilla_combo_componentes');
        Schema::dropIfExists('plantillas_combo');
    }
};

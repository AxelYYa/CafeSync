<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id('id_categoria');
            $table->foreignId('id_categoria_padre')->nullable()->constrained('categorias', 'id_categoria');
            $table->string('nombre', 80)->unique();
            $table->string('slug', 90)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->unsignedSmallInteger('orden')->default(0);
            $table->boolean('destacada')->default(false);
            $table->boolean('activa')->default(true);
            $table->timestamps();
        });

        Schema::create('alergenos', function (Blueprint $table) {
            $table->id('id_alergeno');
            $table->string('nombre', 60)->unique();
            $table->timestamps();
        });

        Schema::create('ingrediente_alergeno', function (Blueprint $table) {
            $table->foreignId('id_ingrediente')->constrained('ingredientes', 'id_ingrediente')->cascadeOnDelete();
            $table->foreignId('id_alergeno')->constrained('alergenos', 'id_alergeno')->cascadeOnDelete();

            $table->primary(['id_ingrediente', 'id_alergeno']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingrediente_alergeno');
        Schema::dropIfExists('alergenos');
        Schema::dropIfExists('categorias');
    }
};

<?php

namespace Database\Factories;

use App\Models\GrupoModificador;
use App\Models\OpcionModificador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OpcionModificador>
 */
class OpcionModificadorFactory extends Factory
{
    protected $model = OpcionModificador::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_grupo' => GrupoModificador::factory(),
            'clave' => fake()->unique()->slug(2),
            'nombre' => fake()->words(2, true),
            'precio' => 0,
            'orden' => 0,
            'activa' => true,
        ];
    }
}

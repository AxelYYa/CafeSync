<?php

namespace Database\Factories;

use App\Enums\TipoGrupoModificador;
use App\Models\GrupoModificador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GrupoModificador>
 */
class GrupoModificadorFactory extends Factory
{
    protected $model = GrupoModificador::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clave' => fake()->unique()->slug(2),
            'nombre' => fake()->words(2, true),
            'tipo' => TipoGrupoModificador::Multiple,
            'min_seleccion' => 0,
            'max_por_opcion' => 1,
            'orden' => 0,
            'activo' => true,
        ];
    }

    public function tipo(TipoGrupoModificador $tipo, int $maxPorOpcion = 1): static
    {
        return $this->state(fn () => ['tipo' => $tipo, 'max_por_opcion' => $maxPorOpcion]);
    }
}

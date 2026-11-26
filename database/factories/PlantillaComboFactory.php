<?php

namespace Database\Factories;

use App\Models\PlantillaCombo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PlantillaCombo>
 */
class PlantillaComboFactory extends Factory
{
    protected $model = PlantillaCombo::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Combo '.fake()->unique()->word(),
            'descripcion' => fake()->sentence(),
        ];
    }
}

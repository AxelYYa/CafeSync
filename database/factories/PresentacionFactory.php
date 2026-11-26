<?php

namespace Database\Factories;

use App\Enums\TamanoBebida;
use App\Models\Presentacion;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Presentacion>
 */
class PresentacionFactory extends Factory
{
    protected $model = Presentacion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_producto' => Producto::factory(),
            'nombre' => 'Individual',
            'precio' => fake()->randomFloat(2, 20, 120),
            'es_combo' => false,
            'predeterminada' => true,
            'orden' => 0,
            'activa' => true,
        ];
    }

    public function tamano(TamanoBebida $tamano, string $precio): static
    {
        return $this->state(fn () => [
            'nombre' => $tamano->etiqueta(),
            'tamano' => $tamano,
            'precio' => $precio,
            'predeterminada' => $tamano === TamanoBebida::Chico,
            'orden' => array_search($tamano, TamanoBebida::cases(), true),
        ]);
    }
}

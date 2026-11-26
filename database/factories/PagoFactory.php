<?php

namespace Database\Factories;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use App\Models\Orden;
use App\Models\Pago;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pago>
 */
class PagoFactory extends Factory
{
    protected $model = Pago::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id_orden' => Orden::factory(),
            'id_usuario' => Usuario::factory(),
            'metodo' => MetodoPago::Efectivo,
            'monto' => '100.00',
            'monto_recibido' => '100.00',
            'cambio' => '0.00',
            'estado' => EstadoPago::Aprobado,
            'pagado_en' => now(),
        ];
    }
}

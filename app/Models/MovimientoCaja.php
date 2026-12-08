<?php

namespace App\Models;

use App\Enums\TipoMovimientoCaja;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Entrada o salida de efectivo que no es una venta (cambio adicional, pago a proveedor, retiro…).
 */
class MovimientoCaja extends Model
{
    protected $table = 'movimientos_caja';

    protected $primaryKey = 'id_movimiento_caja';

    protected $fillable = ['id_sesion_caja', 'id_usuario', 'tipo', 'monto', 'motivo'];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimientoCaja::class,
            'monto' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<SesionCaja, $this>
     */
    public function sesion(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'id_sesion_caja', 'id_sesion_caja');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}

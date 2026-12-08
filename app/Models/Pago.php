<?php

namespace App\Models;

use App\Enums\EstadoPago;
use App\Enums\MetodoPago;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro interno del cobro de una orden (uno por orden). La tarjeta se cobra en una terminal física
 * independiente; aquí solo se guardan la referencia y los últimos 4 dígitos, nunca el número completo.
 */
class Pago extends Model
{
    use HasFactory;

    /**
     * @return BelongsTo<SesionCaja, $this>
     */
    public function sesionCaja(): BelongsTo
    {
        return $this->belongsTo(SesionCaja::class, 'id_sesion_caja', 'id_sesion_caja');
    }

    protected $table = 'pagos';

    protected $primaryKey = 'id_pago';

    protected $fillable = [
        'id_orden',
        'id_usuario',
        'id_sesion_caja',
        'metodo',
        'monto',
        'monto_recibido',
        'cambio',
        'referencia',
        'ultimos_digitos',
        'estado',
        'pagado_en',
        'reembolsado_en',
        'id_usuario_reembolso',
        'motivo_reembolso',
    ];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'metodo' => MetodoPago::class,
            'estado' => EstadoPago::class,
            'monto' => 'decimal:2',
            'monto_recibido' => 'decimal:2',
            'cambio' => 'decimal:2',
            'pagado_en' => 'datetime',
            'reembolsado_en' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Orden, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->belongsTo(Orden::class, 'id_orden', 'id_orden');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuarioReembolso(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_reembolso', 'id_usuario');
    }
}

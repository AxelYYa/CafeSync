<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Turno de caja: desde la apertura con un fondo inicial hasta el corte con el efectivo contado.
 */
class SesionCaja extends Model
{
    protected $table = 'sesiones_caja';

    protected $primaryKey = 'id_sesion_caja';

    protected $fillable = [
        'id_usuario_apertura',
        'abierta_en',
        'monto_inicial',
        'id_usuario_cierre',
        'cerrada_en',
        'efectivo_esperado',
        'efectivo_contado',
        'diferencia',
        'total_tarjeta',
        'nota_cierre',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'abierta_en' => 'datetime',
            'cerrada_en' => 'datetime',
            'monto_inicial' => 'decimal:2',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'total_tarjeta' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuarioApertura(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_apertura', 'id_usuario');
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuarioCierre(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario_cierre', 'id_usuario');
    }

    /**
     * @return HasMany<MovimientoCaja, $this>
     */
    public function movimientos(): HasMany
    {
        return $this->hasMany(MovimientoCaja::class, 'id_sesion_caja', 'id_sesion_caja')->orderBy('id_movimiento_caja');
    }

    /**
     * @return HasMany<Pago, $this>
     */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'id_sesion_caja', 'id_sesion_caja');
    }

    public function estaAbierta(): bool
    {
        return $this->cerrada_en === null;
    }
}

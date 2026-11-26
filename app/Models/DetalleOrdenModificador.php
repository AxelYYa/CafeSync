<?php

namespace App\Models;

use App\Enums\AccionModificador;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Personalización de un renglón vendido, guardada con el nombre y el precio aplicados en ese momento
 * para que el historial no cambie si después se edita el catálogo.
 */
class DetalleOrdenModificador extends Model
{
    protected $table = 'detalle_orden_modificadores';

    protected $primaryKey = 'id_detalle_modificador';

    protected $fillable = [
        'id_detalle_orden',
        'id_opcion',
        'id_ingrediente',
        'accion',
        'grupo_snapshot',
        'nombre_snapshot',
        'cantidad',
        'precio_unitario',
        'subtotal',
    ];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'accion' => AccionModificador::class,
            'cantidad' => 'integer',
            'precio_unitario' => 'decimal:2',
            'subtotal' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<DetalleOrden, $this>
     */
    public function detalle(): BelongsTo
    {
        return $this->belongsTo(DetalleOrden::class, 'id_detalle_orden', 'id_detalle_orden');
    }

    /**
     * @return BelongsTo<OpcionModificador, $this>
     */
    public function opcion(): BelongsTo
    {
        return $this->belongsTo(OpcionModificador::class, 'id_opcion', 'id_opcion');
    }

    /**
     * @return BelongsTo<Ingrediente, $this>
     */
    public function ingrediente(): BelongsTo
    {
        return $this->belongsTo(Ingrediente::class, 'id_ingrediente', 'id_ingrediente');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Insumo y cantidad que consume una unidad de una opción de modificador, en la unidad base del insumo.
 */
class OpcionIngrediente extends Model
{
    protected $table = 'opcion_ingredientes';

    protected $primaryKey = 'id_opcion_ingrediente';

    protected $fillable = ['id_opcion', 'id_ingrediente', 'cantidad'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3'];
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

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Opción de un grupo de modificadores con su precio y lo que consume:
 * - `consumos`: insumos por unidad elegida (un shot de jarabe, la receta de un cold foam, una porción de tocino);
 * - `id_ingrediente_sustituto`: insumo que reemplaza al de la receta en su misma cantidad (leche de avena);
 * - `factor`: multiplica la cantidad del insumo de la receta ligado al grupo (poco hielo = 0.5);
 * - `id_producto`: producto que representa la opción (piezas de una caja).
 */
class OpcionModificador extends Model
{
    use HasFactory;

    protected $table = 'opciones_modificador';

    protected $primaryKey = 'id_opcion';

    protected $fillable = ['id_grupo', 'clave', 'nombre', 'precio', 'factor', 'id_ingrediente_sustituto', 'id_producto', 'orden', 'activa'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'factor' => 'decimal:2',
            'orden' => 'integer',
            'activa' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<GrupoModificador, $this>
     */
    public function grupo(): BelongsTo
    {
        return $this->belongsTo(GrupoModificador::class, 'id_grupo', 'id_grupo');
    }

    /**
     * @return HasMany<OpcionIngrediente, $this>
     */
    public function consumos(): HasMany
    {
        return $this->hasMany(OpcionIngrediente::class, 'id_opcion', 'id_opcion');
    }

    /**
     * @return BelongsTo<Ingrediente, $this>
     */
    public function ingredienteSustituto(): BelongsTo
    {
        return $this->belongsTo(Ingrediente::class, 'id_ingrediente_sustituto', 'id_ingrediente');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }
}

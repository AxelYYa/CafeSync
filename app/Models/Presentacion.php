<?php

namespace App\Models;

use App\Enums\TamanoBebida;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Forma de venta de un producto con su propio precio y receta: un tamaño de bebida (chico, mediano, grande),
 * una pieza, un combo o una caja con cierta cantidad de piezas. Evita duplicar productos por tamaño.
 */
class Presentacion extends Model
{
    use HasFactory;

    protected $table = 'presentaciones';

    protected $primaryKey = 'id_presentacion';

    protected $fillable = [
        'id_producto',
        'nombre',
        'tamano',
        'precio',
        'es_combo',
        'id_plantilla_combo',
        'piezas',
        'predeterminada',
        'orden',
        'activa',
    ];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'tamano' => TamanoBebida::class,
            'precio' => 'decimal:2',
            'es_combo' => 'boolean',
            'piezas' => 'integer',
            'predeterminada' => 'boolean',
            'orden' => 'integer',
            'activa' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'id_producto', 'id_producto');
    }

    /**
     * @return HasMany<Receta, $this>
     */
    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'id_presentacion', 'id_presentacion');
    }

    /**
     * @return HasOne<Receta, $this>
     */
    public function recetaActiva(): HasOne
    {
        return $this->hasOne(Receta::class, 'id_presentacion', 'id_presentacion')->where('activa', true);
    }

    /**
     * @return BelongsTo<PlantillaCombo, $this>
     */
    public function plantillaCombo(): BelongsTo
    {
        return $this->belongsTo(PlantillaCombo::class, 'id_plantilla_combo', 'id_plantilla_combo');
    }

    public function capacidadMl(): ?int
    {
        return $this->tamano?->capacidadMl();
    }
}

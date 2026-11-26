<?php

namespace App\Models;

use App\Enums\CompatibilidadLeche;
use App\Enums\TemperaturaProducto;
use App\Enums\TipoProducto;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Producto extends Model
{
    use HasFactory;

    protected $table = 'productos';

    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'id_estacion',
        'id_categoria',
        'nombre',
        'slug',
        'descripcion',
        'tipo',
        'compatibilidad_leche',
        'temperatura',
        'calentable',
        'ilustracion',
        'imagen_ruta',
        'precio',
        'activo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activo' => 'boolean',
            'tipo' => TipoProducto::class,
            'compatibilidad_leche' => CompatibilidadLeche::class,
            'temperatura' => TemperaturaProducto::class,
            'calentable' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Estacion, $this>
     */
    public function estacion(): BelongsTo
    {
        return $this->belongsTo(Estacion::class, 'id_estacion', 'id_estacion');
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Categorías adicionales en las que aparece (por ejemplo, «Especialidades CaféSync»).
     *
     * @return BelongsToMany<Categoria, $this>
     */
    public function categorias(): BelongsToMany
    {
        return $this->belongsToMany(Categoria::class, 'categoria_producto', 'id_producto', 'id_categoria')->withPivot('orden');
    }

    /**
     * @return HasMany<Presentacion, $this>
     */
    public function presentaciones(): HasMany
    {
        return $this->hasMany(Presentacion::class, 'id_producto', 'id_producto')->orderBy('orden');
    }

    /**
     * Grupos de personalización que admite el producto, con su configuración particular.
     *
     * @return BelongsToMany<GrupoModificador, $this>
     */
    public function gruposModificadores(): BelongsToMany
    {
        return $this->belongsToMany(GrupoModificador::class, 'producto_grupo_modificador', 'id_producto', 'id_grupo')
            ->withPivot(['obligatorio', 'id_opcion_predeterminada', 'max_por_opcion', 'orden'])
            ->orderByPivot('orden');
    }

    /**
     * Opciones de un grupo compatible que no aplican a este producto (por ejemplo, «sin hielo» en un frappé).
     *
     * @return BelongsToMany<OpcionModificador, $this>
     */
    public function opcionesExcluidas(): BelongsToMany
    {
        return $this->belongsToMany(OpcionModificador::class, 'producto_opcion_excluida', 'id_producto', 'id_opcion');
    }

    /**
     * @return HasMany<Receta, $this>
     */
    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class, 'id_producto', 'id_producto');
    }

    /**
     * @return HasOne<Receta, $this>
     */
    public function recetaActiva(): HasOne
    {
        return $this->hasOne(Receta::class, 'id_producto', 'id_producto')->where('activa', true);
    }

    /**
     * @param  Builder<Producto>  $query
     * @return Builder<Producto>
     */
    public function scopeVendibles(Builder $query): Builder
    {
        return $query->where('activo', true)
            ->whereHas('estacion', fn (Builder $estaciones) => $estaciones->where('activa', true));
    }
}

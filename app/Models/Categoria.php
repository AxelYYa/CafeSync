<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría del catálogo. Un producto tiene una categoría principal (`productos.id_categoria`) y puede
 * aparecer además en otras, como «Especialidades CaféSync», sin duplicar su registro.
 */
class Categoria extends Model
{
    use HasFactory;

    protected $table = 'categorias';

    protected $primaryKey = 'id_categoria';

    protected $fillable = ['id_categoria_padre', 'nombre', 'slug', 'descripcion', 'orden', 'destacada', 'activa'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'destacada' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function padre(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria_padre', 'id_categoria');
    }

    /**
     * @return HasMany<Categoria, $this>
     */
    public function subcategorias(): HasMany
    {
        return $this->hasMany(Categoria::class, 'id_categoria_padre', 'id_categoria')->orderBy('orden');
    }

    /**
     * Productos cuya categoría principal es esta.
     *
     * @return HasMany<Producto, $this>
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'id_categoria', 'id_categoria');
    }

    /**
     * Productos de otras categorías que también se muestran aquí.
     *
     * @return BelongsToMany<Producto, $this>
     */
    public function productosRelacionados(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'categoria_producto', 'id_categoria', 'id_producto')
            ->withPivot('orden')
            ->orderByPivot('orden');
    }

    /**
     * @param  Builder<Categoria>  $query
     * @return Builder<Categoria>
     */
    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activa', true);
    }
}

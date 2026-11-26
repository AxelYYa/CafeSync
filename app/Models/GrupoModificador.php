<?php

namespace App\Models;

use App\Enums\TipoGrupoModificador;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Grupo reutilizable de personalizaciones (leche, jarabes, hielo, proteínas…). Cada producto declara
 * en `producto_grupo_modificador` qué grupos le aplican; el POS solo muestra esos.
 */
class GrupoModificador extends Model
{
    use HasFactory;

    protected $table = 'grupos_modificadores';

    protected $primaryKey = 'id_grupo';

    protected $fillable = ['clave', 'nombre', 'tipo', 'descripcion', 'min_seleccion', 'max_seleccion', 'max_por_opcion', 'orden', 'activo'];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoGrupoModificador::class,
            'min_seleccion' => 'integer',
            'max_seleccion' => 'integer',
            'max_por_opcion' => 'integer',
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * @return HasMany<OpcionModificador, $this>
     */
    public function opciones(): HasMany
    {
        return $this->hasMany(OpcionModificador::class, 'id_grupo', 'id_grupo')->orderBy('orden');
    }

    /**
     * @return BelongsToMany<Producto, $this>
     */
    public function productos(): BelongsToMany
    {
        return $this->belongsToMany(Producto::class, 'producto_grupo_modificador', 'id_grupo', 'id_producto')
            ->withPivot(['obligatorio', 'id_opcion_predeterminada', 'max_por_opcion', 'orden']);
    }
}

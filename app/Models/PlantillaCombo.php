<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Componentes que acompañan a un producto cuando se vende en combo (por ejemplo, hash brown y café chico).
 * Varias presentaciones «combo» comparten la misma plantilla.
 */
class PlantillaCombo extends Model
{
    use HasFactory;

    protected $table = 'plantillas_combo';

    protected $primaryKey = 'id_plantilla_combo';

    protected $fillable = ['nombre', 'descripcion'];

    /**
     * @return HasMany<ComponenteCombo, $this>
     */
    public function componentes(): HasMany
    {
        return $this->hasMany(ComponenteCombo::class, 'id_plantilla_combo', 'id_plantilla_combo')->orderBy('orden');
    }
}

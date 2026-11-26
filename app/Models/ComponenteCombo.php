<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Componente de un combo: la presentación incluida por defecto y, si se permite, la categoría de la que
 * puede elegirse un sustituto pagando la diferencia.
 */
class ComponenteCombo extends Model
{
    protected $table = 'plantilla_combo_componentes';

    protected $primaryKey = 'id_componente';

    protected $fillable = ['id_plantilla_combo', 'nombre', 'id_presentacion_predeterminada', 'id_categoria_sustitucion', 'orden'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['orden' => 'integer'];
    }

    /**
     * @return BelongsTo<PlantillaCombo, $this>
     */
    public function plantilla(): BelongsTo
    {
        return $this->belongsTo(PlantillaCombo::class, 'id_plantilla_combo', 'id_plantilla_combo');
    }

    /**
     * @return BelongsTo<Presentacion, $this>
     */
    public function presentacionPredeterminada(): BelongsTo
    {
        return $this->belongsTo(Presentacion::class, 'id_presentacion_predeterminada', 'id_presentacion');
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoriaSustitucion(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'id_categoria_sustitucion', 'id_categoria');
    }
}

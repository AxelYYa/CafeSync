<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Alergeno extends Model
{
    protected $table = 'alergenos';

    protected $primaryKey = 'id_alergeno';

    protected $fillable = ['nombre'];

    /**
     * @return BelongsToMany<Ingrediente, $this>
     */
    public function ingredientes(): BelongsToMany
    {
        return $this->belongsToMany(Ingrediente::class, 'ingrediente_alergeno', 'id_alergeno', 'id_ingrediente');
    }
}

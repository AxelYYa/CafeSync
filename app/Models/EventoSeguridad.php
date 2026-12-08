<?php

namespace App\Models;

use App\Enums\TipoEventoSeguridad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Evento de la bitácora de seguridad. Se conserva 180 días (`php artisan model:prune`, programado a diario).
 */
class EventoSeguridad extends Model
{
    use MassPrunable;

    public const DIAS_CONSERVADOS = 180;

    public const UPDATED_AT = null;

    protected $table = 'eventos_seguridad';

    protected $primaryKey = 'id_evento';

    protected $fillable = ['tipo', 'id_usuario', 'identificador', 'ip', 'agente', 'detalle'];

    /**
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoEventoSeguridad::class,
            'detalle' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Usuario, $this>
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    /**
     * @return Builder<EventoSeguridad>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::DIAS_CONSERVADOS));
    }
}

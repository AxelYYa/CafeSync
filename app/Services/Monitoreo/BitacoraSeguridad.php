<?php

namespace App\Services\Monitoreo;

use App\Enums\TipoEventoSeguridad;
use App\Models\EventoSeguridad;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Registra eventos de seguridad en la base (para la pantalla de monitoreo) y en el canal de log `seguridad`
 * (storage/logs/seguridad-AAAA-MM-DD.log). Nunca guarda contraseñas, códigos ni respuestas secretas.
 * Si la base no está disponible, el evento queda al menos en el archivo de log.
 */
class BitacoraSeguridad
{
    public function __construct(private readonly Request $request) {}

    /**
     * @param  array<string, scalar|null>  $detalle
     */
    public function registrar(TipoEventoSeguridad $tipo, ?Usuario $usuario = null, ?string $identificador = null, array $detalle = []): void
    {
        $datos = [
            'tipo' => $tipo->value,
            'id_usuario' => $usuario?->id_usuario,
            'identificador' => $identificador !== null ? Str::limit(Str::lower(trim($identificador)), 177) : null,
            'ip' => $this->request->ip(),
            'agente' => Str::limit((string) $this->request->userAgent(), 252),
            'detalle' => $detalle ?: null,
        ];

        Log::channel('seguridad')->log($tipo->esAlerta() ? 'warning' : 'info', $tipo->etiqueta(), $datos);

        try {
            EventoSeguridad::create($datos);
        } catch (Throwable $error) {
            Log::channel('seguridad')->error('No se pudo guardar el evento de seguridad en la base.', ['error' => $error->getMessage()]);
        }
    }
}

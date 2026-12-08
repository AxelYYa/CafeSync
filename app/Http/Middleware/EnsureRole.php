<?php

namespace App\Http\Middleware;

use App\Enums\TipoEventoSeguridad;
use App\Services\Monitoreo\BitacoraSeguridad;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Permite el paso sólo a usuarios autenticados cuyo rol esté en la lista (p. ej. rol:gerente).
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();

        if ($usuario === null) {
            abort(401);
        }

        if (! $usuario->tieneRol(...$roles)) {
            app(BitacoraSeguridad::class)->registrar(TipoEventoSeguridad::AccesoDenegado, $usuario, $usuario->username, ['metodo' => $request->method(), 'ruta' => '/'.$request->path()]);

            abort(403, 'No tienes permiso para realizar esta acción.');
        }

        return $next($request);
    }
}

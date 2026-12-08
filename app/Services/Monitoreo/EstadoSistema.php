<?php

namespace App\Services\Monitoreo;

use App\Enums\EstadoOrden;
use App\Enums\EstadoPago;
use App\Enums\TipoEventoSeguridad;
use App\Models\EventoSeguridad;
use App\Models\HistorialEstadoOrden;
use App\Models\Orden;
use App\Models\Pago;
use App\Services\Respaldos\RespaldoService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Datos de la pantalla de monitoreo: salud de la aplicación (base de datos, respaldos, errores registrados),
 * seguridad (eventos de las últimas 24 horas) y métricas de operación del día.
 */
class EstadoSistema
{
    /** Un respaldo con más horas que esto se marca como atrasado (el programado es diario). */
    public const HORAS_RESPALDO_ATRASADO = 26;

    public function __construct(private readonly RespaldoService $respaldos) {}

    /**
     * @return array{ok: bool, motor: string, milisegundos: ?float, error: ?string}
     */
    public function baseDeDatos(): array
    {
        $inicio = microtime(true);

        try {
            DB::select('select 1');

            return ['ok' => true, 'motor' => DB::connection()->getDriverName(), 'milisegundos' => round((microtime(true) - $inicio) * 1000, 1), 'error' => null];
        } catch (Throwable $error) {
            return ['ok' => false, 'motor' => DB::connection()->getDriverName(), 'milisegundos' => null, 'error' => $error->getMessage()];
        }
    }

    /**
     * @return array{archivo: ?string, fecha: ?Carbon, kilobytes: ?float, atrasado: bool, total: int}
     */
    public function ultimoRespaldo(): array
    {
        $lista = $this->respaldos->lista();
        $archivo = $lista[0] ?? null;
        $fecha = $archivo ? now()->setTimestamp(filemtime($archivo)) : null;

        return [
            'archivo' => $archivo ? basename($archivo) : null,
            'fecha' => $fecha,
            'kilobytes' => $archivo ? round(filesize($archivo) / 1024, 1) : null,
            'atrasado' => $fecha === null || $fecha->diffInHours(now()) > self::HORAS_RESPALDO_ATRASADO,
            'total' => count($lista),
        ];
    }

    /**
     * Errores registrados hoy en el log de la aplicación (canal diario o archivo único).
     *
     * @return array{errores: int, archivo: ?string, ultimos: list<string>}
     */
    public function erroresDeHoy(): array
    {
        $candidatos = [storage_path('logs/laravel-'.now()->format('Y-m-d').'.log'), storage_path('logs/laravel.log')];
        $archivo = collect($candidatos)->first(fn (string $ruta) => is_file($ruta));

        if ($archivo === null) {
            return ['errores' => 0, 'archivo' => null, 'ultimos' => []];
        }

        $hoy = '['.now()->format('Y-m-d');
        $lineas = [];
        $manejador = fopen($archivo, 'rb');

        while (($linea = fgets($manejador)) !== false) {
            if (str_starts_with($linea, $hoy) && preg_match('/\.(ERROR|CRITICAL|ALERT|EMERGENCY):/', $linea)) {
                $lineas[] = mb_substr(trim($linea), 0, 220);
            }
        }

        fclose($manejador);

        return ['errores' => count($lineas), 'archivo' => basename($archivo), 'ultimos' => array_slice(array_reverse($lineas), 0, 5)];
    }

    /**
     * @return array{por_tipo: Collection<string, int>, alertas: int, recientes: Collection<int, EventoSeguridad>}
     */
    public function seguridad(): array
    {
        $porTipo = EventoSeguridad::query()
            ->where('created_at', '>=', now()->subDay())
            ->selectRaw('tipo, count(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo')
            ->map(fn ($total) => (int) $total);

        return [
            'por_tipo' => $porTipo,
            'alertas' => collect(TipoEventoSeguridad::cases())->filter->esAlerta()->sum(fn (TipoEventoSeguridad $tipo) => $porTipo[$tipo->value] ?? 0),
            'recientes' => EventoSeguridad::query()->with('usuario:id_usuario,nombre,username')->latest('id_evento')->limit(30)->get(),
        ];
    }

    /**
     * @return array{ordenes_cobradas: int, ventas: string, canceladas: int, minutos_preparacion: ?float}
     */
    public function operacionDeHoy(): array
    {
        $inicio = now()->startOfDay();
        $listas = HistorialEstadoOrden::query()
            ->where('estado_nuevo', EstadoOrden::Lista->value)
            ->where('fecha_cambio', '>=', $inicio)
            ->with('orden:id_orden,created_at')
            ->get();

        $minutos = $listas->map(fn ($cambio) => $cambio->orden ? $cambio->orden->created_at->diffInSeconds($cambio->fecha_cambio) / 60 : null)->filter(fn ($valor) => $valor !== null);

        return [
            'ordenes_cobradas' => Pago::query()->where('pagado_en', '>=', $inicio)->where('estado', EstadoPago::Aprobado->value)->count(),
            'ventas' => number_format((float) Pago::query()->where('pagado_en', '>=', $inicio)->where('estado', EstadoPago::Aprobado->value)->sum('monto'), 2, '.', ''),
            'canceladas' => Orden::query()->where('estado', EstadoOrden::Cancelada->value)->where('updated_at', '>=', $inicio)->count(),
            'minutos_preparacion' => $minutos->isEmpty() ? null : round($minutos->avg(), 1),
        ];
    }
}

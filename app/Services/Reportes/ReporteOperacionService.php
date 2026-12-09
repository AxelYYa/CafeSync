<?php

namespace App\Services\Reportes;

use App\Enums\EstadoOrden;
use App\Enums\TipoMovimiento;
use App\Models\HistorialEstadoOrden;
use App\Models\Ingrediente;
use App\Models\MovimientoInventario;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Reportes de operación para el gerente (Sprint 5B, B-63): movimientos de inventario por insumo en un periodo
 * y tiempos de preparación (desde que se captura la orden hasta que queda «lista»).
 */
class ReporteOperacionService
{
    /**
     * Totales por insumo y tipo de movimiento en el periodo, en la unidad base del insumo.
     *
     * @return list<array{insumo: string, unidad: string, existencia: string, minimo: string, bajo_minimo: bool, entradas: string, salidas: string, consumo: string, merma: string, ajustes: string, reversiones: string}>
     */
    public function inventario(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $totales = MovimientoInventario::query()
            ->whereBetween('fecha_movimiento', [$desde, $hasta])
            ->select('id_ingrediente', 'tipo', DB::raw('SUM(CASE WHEN incrementa = 1 THEN cantidad ELSE -cantidad END) as neto'))
            ->groupBy('id_ingrediente', 'tipo')
            ->get()
            ->groupBy('id_ingrediente');

        if ($totales->isEmpty()) {
            return [];
        }

        $formato = fn (float $valor): string => rtrim(rtrim(number_format(abs($valor), 3, '.', ''), '0'), '.') ?: '0';

        return Ingrediente::query()
            ->whereIn('id_ingrediente', $totales->keys())
            ->orderBy('nombre')
            ->get()
            ->map(function (Ingrediente $ingrediente) use ($totales, $formato): array {
                $porTipo = $totales[$ingrediente->id_ingrediente]->mapWithKeys(fn ($fila) => [$fila->tipo->value => (float) $fila->neto]);
                $ajustes = (float) $porTipo->get(TipoMovimiento::Ajuste->value, 0);

                return [
                    'insumo' => $ingrediente->nombre,
                    'unidad' => $ingrediente->unidad_medida,
                    'existencia' => $formato((float) $ingrediente->stock_actual),
                    'minimo' => $formato((float) $ingrediente->stock_minimo),
                    'bajo_minimo' => $ingrediente->estaBajoMinimo(),
                    'entradas' => $formato((float) $porTipo->get(TipoMovimiento::Entrada->value, 0)),
                    'salidas' => $formato((float) $porTipo->get(TipoMovimiento::Salida->value, 0)),
                    'consumo' => $formato((float) $porTipo->get(TipoMovimiento::Consumo->value, 0)),
                    'merma' => $formato((float) $porTipo->get(TipoMovimiento::Merma->value, 0)),
                    'ajustes' => ($ajustes < 0 ? '−' : '+').$formato($ajustes),
                    'reversiones' => $formato((float) $porTipo->get(TipoMovimiento::Reversion->value, 0)),
                ];
            })
            ->all();
    }

    /**
     * Minutos entre la captura de cada orden y su paso a «lista», con promedio, mediana y máximo, por canal y por día.
     *
     * @return array{ordenes: int, promedio: ?float, mediana: ?float, maximo: ?float, por_canal: list<array{canal: string, ordenes: int, promedio: float}>, por_dia: list<array{dia: string, ordenes: int, promedio: float}>}
     */
    public function tiemposPreparacion(CarbonImmutable $desde, CarbonImmutable $hasta): array
    {
        $tiempos = HistorialEstadoOrden::query()
            ->where('estado_nuevo', EstadoOrden::Lista->value)
            ->whereBetween('fecha_cambio', [$desde, $hasta])
            ->with('orden:id_orden,canal_origen,created_at')
            ->orderBy('fecha_cambio')
            ->get()
            ->filter(fn ($cambio) => $cambio->orden !== null)
            ->unique('id_orden')
            ->map(fn ($cambio) => [
                'canal' => $cambio->orden->canal_origen->etiqueta(),
                'dia' => $cambio->fecha_cambio->format('Y-m-d'),
                'minutos' => $cambio->orden->created_at->diffInSeconds($cambio->fecha_cambio) / 60,
            ])
            ->values();

        if ($tiempos->isEmpty()) {
            return ['ordenes' => 0, 'promedio' => null, 'mediana' => null, 'maximo' => null, 'por_canal' => [], 'por_dia' => []];
        }

        $agrupar = fn (string $clave) => $tiempos->groupBy($clave)
            ->map(fn ($grupo, $valor) => [$clave => (string) $valor, 'ordenes' => $grupo->count(), 'promedio' => round($grupo->avg('minutos'), 1)])
            ->sortKeys()
            ->values()
            ->all();

        return [
            'ordenes' => $tiempos->count(),
            'promedio' => round($tiempos->avg('minutos'), 1),
            'mediana' => round((float) $tiempos->median('minutos'), 1),
            'maximo' => round($tiempos->max('minutos'), 1),
            'por_canal' => $agrupar('canal'),
            'por_dia' => $agrupar('dia'),
        ];
    }
}

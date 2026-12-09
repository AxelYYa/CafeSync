<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reportes\ReporteOperacionService;
use App\Services\Reportes\ReporteVentasService;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Reporte de operación (Sprint 5B, B-63): movimientos de inventario por insumo y tiempos de preparación en un periodo.
 */
class ReporteOperacionController extends Controller
{
    public function __construct(
        private readonly ReporteOperacionService $operacion,
        private readonly ReporteVentasService $ventas,
    ) {}

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        [$desde, $hasta] = $this->ventas->rango($filtros['desde'] ?? now()->subDays(6)->toDateString(), $filtros['hasta'] ?? null);

        return view('admin.reportes.operacion', [
            'desde' => $desde,
            'hasta' => $hasta,
            'inventario' => $this->operacion->inventario($desde, $hasta),
            'tiempos' => $this->operacion->tiemposPreparacion($desde, $hasta),
        ]);
    }
}

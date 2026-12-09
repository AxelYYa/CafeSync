<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Reportes\ReporteVentasService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reporte de ventas cerradas por periodo, canal y producto, con exportación a CSV (README CP-15).
 */
class ReporteVentasController extends Controller
{
    public function __construct(private readonly ReporteVentasService $ventas) {}

    public function index(Request $request): View
    {
        $filtros = $this->validar($request);

        return view('admin.reportes.ventas', [
            'resumen' => $this->ventas->resumen($filtros['desde'] ?? null, $filtros['hasta'] ?? null),
            'ordenes' => $this->ventas->ordenes($filtros['desde'] ?? null, $filtros['hasta'] ?? null),
        ]);
    }

    public function exportar(Request $request): StreamedResponse
    {
        $filtros = $this->validar($request);
        [$desde, $hasta] = $this->ventas->rango($filtros['desde'] ?? null, $filtros['hasta'] ?? null);
        $ordenes = $this->ventas->ordenes($filtros['desde'] ?? null, $filtros['hasta'] ?? null);

        return response()->streamDownload(function () use ($ordenes): void {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Folio', 'Cerrada', 'Canal', 'Cajero', 'Total']);

            foreach ($ordenes as $orden) {
                fputcsv($salida, [
                    $orden->folio,
                    $orden->cerrada_en->format('Y-m-d H:i:s'),
                    $orden->canal_origen->etiqueta(),
                    $orden->usuario?->nombre ?? '',
                    number_format((float) $orden->total, 2, '.', ''),
                ]);
            }

            fclose($salida);
        }, "ventas-{$desde->format('Ymd')}-{$hasta->format('Ymd')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @return array{desde?: ?string, hasta?: ?string}
     */
    private function validar(Request $request): array
    {
        return $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);
    }
}

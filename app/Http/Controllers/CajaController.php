<?php

namespace App\Http\Controllers;

use App\Enums\TipoMovimientoCaja;
use App\Exceptions\ReglaNegocioException;
use App\Models\SesionCaja;
use App\Services\Caja\CajaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Apertura, movimientos y cierre de caja. Es un registro de lo que entra y sale: no se conecta con el cajón.
 */
class CajaController extends Controller
{
    public function __construct(private readonly CajaService $caja) {}

    public function index(Request $request): View
    {
        $abierta = $this->caja->abierta()?->load(['usuarioApertura', 'movimientos.usuario']);

        return view('caja.index', [
            'abierta' => $abierta,
            'resumen' => $abierta ? $this->caja->resumen($abierta) : null,
            'historial' => SesionCaja::query()->whereNotNull('cerrada_en')->with(['usuarioApertura', 'usuarioCierre'])
                ->latest('id_sesion_caja')->limit($request->user()->esGerente() ? 30 : 5)->get(),
        ]);
    }

    public function abrir(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('apertura', ['monto_inicial' => ['required', 'numeric', 'min:0', 'max:100000']]);

        return $this->ejecutar('apertura', fn () => $this->caja->abrir($request->user(), (string) $datos['monto_inicial']), 'Caja abierta. Ya se puede cobrar.');
    }

    public function movimiento(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('movimiento', [
            'tipo' => ['required', Rule::enum(TipoMovimientoCaja::class)],
            'monto' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'motivo' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        return $this->ejecutar('movimiento', fn () => $this->caja->registrarMovimiento($request->user(), TipoMovimientoCaja::from($datos['tipo']), (string) $datos['monto'], $datos['motivo']), 'Movimiento registrado.');
    }

    public function cerrar(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('cierre', [
            'efectivo_contado' => ['required', 'numeric', 'min:0', 'max:1000000'],
            'nota_cierre' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $sesion = $this->caja->cerrar($request->user(), (string) $datos['efectivo_contado'], $datos['nota_cierre'] ?? null);
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['efectivo_contado' => $error->getMessage()])->errorBag('cierre');
        }

        return redirect()->route('caja.corte', $sesion)->with('estado', 'Caja cerrada.');
    }

    /**
     * Corte de caja imprimible (o guardable como PDF desde el navegador).
     */
    public function corte(SesionCaja $sesion): View
    {
        return view('caja.corte', [
            'sesion' => $sesion->load(['usuarioApertura', 'usuarioCierre', 'movimientos.usuario']),
            'resumen' => $this->caja->resumen($sesion),
        ]);
    }

    private function ejecutar(string $bolsa, callable $accion, string $mensaje): RedirectResponse
    {
        try {
            $accion();
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['caja' => $error->getMessage()])->errorBag($bolsa);
        }

        return redirect()->route('caja.index')->with('estado', $mensaje);
    }
}

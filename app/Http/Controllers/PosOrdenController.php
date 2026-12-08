<?php

namespace App\Http\Controllers;

use App\Enums\CanalOrigen;
use App\Enums\MetodoPago;
use App\Exceptions\ReglaNegocioException;
use App\Models\DetalleOrden;
use App\Models\Orden;
use App\Services\Caja\CajaService;
use App\Services\Ventas\CobroService;
use App\Services\Ventas\OrdenAbiertaService;
use App\Services\Ventas\OrdenService;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Orden abierta del POS. Cada acción responde con el panel de la orden ya actualizado (HTML) para reemplazarlo en la
 * pantalla sin recargarla; los errores de negocio responden 422 con el mensaje para el cajero.
 */
class PosOrdenController extends Controller
{
    /** Relaciones que necesita el panel de la orden. */
    public const RELACIONES = ['pago', 'detalles.modificadores', 'detalles.componentes.modificadores'];

    public function __construct(private readonly OrdenAbiertaService $ordenAbierta) {}

    public function abrir(Request $request): JsonResponse
    {
        $datos = $request->validate(['canal_origen' => ['required', Rule::in(CanalOrigen::valores())]]);

        return $this->panel($this->ordenAbierta->abrir($request->user(), CanalOrigen::from($datos['canal_origen'])));
    }

    public function actualizar(Request $request, Orden $orden): JsonResponse
    {
        $datos = $request->validate([
            'canal_origen' => ['required', Rule::in(CanalOrigen::valores())],
            'nota' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->ejecutar(fn () => $this->ordenAbierta->actualizarDatos($orden, CanalOrigen::from($datos['canal_origen']), $datos['nota'] ?? null), $orden);
    }

    public function agregar(Request $request, Orden $orden): JsonResponse
    {
        [$presentacion, $configuracion, $cantidad] = PosController::leerRenglon($request);

        return $this->ejecutar(fn () => $this->ordenAbierta->agregar($orden, $presentacion, $configuracion, $cantidad), $orden, 'Producto agregado; ya aparece en preparación.');
    }

    public function actualizarRenglon(Request $request, Orden $orden, DetalleOrden $detalle): JsonResponse
    {
        [$presentacion, $configuracion, $cantidad] = PosController::leerRenglon($request);

        return $this->ejecutar(fn () => $this->ordenAbierta->actualizar($this->delaOrden($orden, $detalle), $presentacion, $configuracion, $cantidad), $orden, 'Renglón actualizado.');
    }

    public function quitarRenglon(Orden $orden, DetalleOrden $detalle): JsonResponse
    {
        return $this->ejecutar(fn () => $this->ordenAbierta->quitar($this->delaOrden($orden, $detalle)), $orden, 'Renglón quitado.');
    }

    public function cancelar(Request $request, Orden $orden, OrdenService $ordenes): JsonResponse
    {
        if ($orden->pagada_en !== null) {
            return response()->json(['message' => 'La orden ya se cobró; solo el gerente puede revertirla.'], 422);
        }

        return $this->ejecutar(fn () => $ordenes->cancelar($orden, 'Cancelada en el POS antes de cobrar.', $request->user()), $orden, "Orden {$orden->folio} cancelada.", cerrarPanel: true);
    }

    /**
     * Cobro en el mismo panel, como último paso de la captura (decisión del 2026-12-08).
     */
    public function cobrar(Request $request, Orden $orden, CobroService $cobro): JsonResponse
    {
        $datos = $request->validate([
            'metodo' => ['required', Rule::enum(MetodoPago::class)],
            'monto_recibido' => ['nullable', 'required_if:metodo,efectivo', 'numeric', 'min:0', 'max:100000'],
            'referencia' => ['nullable', 'required_if:metodo,tarjeta', 'string', 'max:40'],
            'ultimos_digitos' => ['nullable', 'digits:4'],
        ], [
            'monto_recibido.required_if' => 'Escribe cuánto efectivo entregó el cliente.',
            'referencia.required_if' => 'Escribe la referencia o el número de autorización de la terminal.',
            'ultimos_digitos.digits' => 'Los últimos dígitos de la tarjeta deben ser 4 números.',
        ]);

        return $this->ejecutar(
            fn () => $cobro->cobrar($orden, $request->user(), MetodoPago::from($datos['metodo']), [
                'monto_recibido' => isset($datos['monto_recibido']) ? (string) $datos['monto_recibido'] : null,
                'referencia' => $datos['referencia'] ?? null,
                'ultimos_digitos' => $datos['ultimos_digitos'] ?? null,
            ]),
            $orden,
            "Orden {$orden->folio} cobrada.",
        );
    }

    private function ejecutar(Closure $accion, Orden $orden, ?string $mensaje = null, bool $cerrarPanel = false): JsonResponse
    {
        try {
            $accion();
        } catch (ReglaNegocioException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }

        return $this->panel($cerrarPanel ? null : $orden->fresh(), $mensaje);
    }

    private function panel(?Orden $orden, ?string $mensaje = null): JsonResponse
    {
        $orden?->load(self::RELACIONES);

        return response()->json([
            'id_orden' => $orden?->id_orden,
            'total' => $orden?->total ?? '0.00',
            'pagada' => $orden?->pagada_en !== null,
            'mensaje' => $mensaje,
            'html' => view('pos._orden', ['orden' => $orden, 'canales' => CanalOrigen::cases(), 'cajaAbierta' => app(CajaService::class)->abierta() !== null])->render(),
        ]);
    }

    private function delaOrden(Orden $orden, DetalleOrden $detalle): DetalleOrden
    {
        abort_unless($detalle->id_orden === $orden->id_orden, 404);

        return $detalle;
    }
}

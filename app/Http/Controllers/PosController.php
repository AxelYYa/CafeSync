<?php

namespace App\Http\Controllers;

use App\Enums\CanalOrigen;
use App\Exceptions\ReglaNegocioException;
use App\Models\DetalleOrden;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Services\Caja\CajaService;
use App\Services\Catalogo\CalculadoraRenglon;
use App\Services\Catalogo\ConfiguracionRenglon;
use App\Services\Catalogo\PersonalizacionPos;
use App\Services\Inventario\DisponibilidadService;
use App\Services\Ventas\OrdenAbiertaService;
use App\Services\Ventas\OrdenService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PosController extends Controller
{
    public function __construct(
        private readonly DisponibilidadService $disponibilidad,
        private readonly OrdenService $ordenes,
        private readonly PersonalizacionPos $personalizacion,
        private readonly OrdenAbiertaService $ordenAbierta,
    ) {}

    public function index(Request $request): View
    {
        $orden = $this->ordenAbierta->actual($request->user());

        return view('pos.index', [
            'catalogo' => $this->personalizacion->catalogo(),
            'disponibilidad' => $this->disponibilidad->porProducto(),
            'canales' => CanalOrigen::cases(),
            'orden' => $orden?->load(PosOrdenController::RELACIONES),
            'cajaAbierta' => app(CajaService::class)->abierta() !== null,
        ]);
    }

    /**
     * Panel de personalización del producto (HTML). Con `detalle` se precarga un renglón para editarlo;
     * con `prefijo` se arma solo la parte de un componente de combo.
     */
    public function personalizar(Request $request, Producto $producto): View
    {
        $datos = $request->validate([
            'detalle' => ['nullable', 'integer'],
            'prefijo' => ['nullable', 'string', 'regex:/^componentes\[\d+\]$/'],
        ]);

        abort_unless($producto->activo, 404);

        $detalle = isset($datos['detalle'])
            ? DetalleOrden::query()->whereNull('id_detalle_padre')->with('componentes')->findOrFail($datos['detalle'])
            : null;

        return view('pos._personalizar', [
            ...$this->personalizacion->paraProducto($producto),
            'detalle' => $detalle,
            'prefijo' => $datos['prefijo'] ?? null,
        ]);
    }

    /**
     * Precio y resumen de una configuración sin guardarla, para mostrarlos mientras el cajero personaliza.
     */
    public function calcular(Request $request, CalculadoraRenglon $calculadora): JsonResponse
    {
        [$presentacion, $configuracion, $cantidad] = self::leerRenglon($request);

        try {
            $resultado = $calculadora->calcular($presentacion, $configuracion);
        } catch (ReglaNegocioException $error) {
            return response()->json(['message' => $error->getMessage()], 422);
        }

        return response()->json([
            'precio_unitario' => $resultado->precioUnitario(),
            'subtotal' => bcmul($resultado->precioUnitario(), (string) $cantidad, 2),
            'alergenos' => $resultado->alergenosTotales(),
        ]);
    }

    /**
     * Captura en una sola petición (flujo anterior al Sprint 5A). La usan los scripts de medición del KDS; el POS ya
     * trabaja con la orden abierta (`PosOrdenController`).
     */
    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'canal_origen' => ['required', Rule::in(CanalOrigen::valores())],
            'nota' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id_producto' => ['required', 'integer', 'exists:productos,id_producto'],
            'items.*.cantidad' => ['required', 'integer', 'min:1', 'max:99'],
        ], [
            'items.required' => 'Agrega al menos un producto a la orden.',
            'items.min' => 'Agrega al menos un producto a la orden.',
        ]);

        try {
            $orden = $this->ordenes->crear(
                $request->user(),
                CanalOrigen::from($datos['canal_origen']),
                array_values($datos['items']),
                $datos['nota'] ?? null,
            );
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['items' => $error->getMessage()]);
        }

        return redirect()->route('pos.index')->with('estado', "Orden {$orden->folio} enviada a preparación.");
    }

    /**
     * Valida y traduce los campos de un renglón enviados por el panel de personalización.
     *
     * @return array{0: Presentacion, 1: array<string, mixed>, 2: int}
     */
    public static function leerRenglon(Request $request): array
    {
        $datos = $request->validate([
            'id_presentacion' => ['required', 'integer', 'exists:presentaciones,id_presentacion'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:20'],
            'comentario' => ['nullable', 'string', 'max:255'],
            'unica' => ['nullable', 'array'],
            'unica.*' => ['nullable', 'integer'],
            'opciones' => ['nullable', 'array'],
            'opciones.*' => ['nullable', 'integer', 'min:0', 'max:20'],
            'quitar_ingredientes' => ['nullable', 'array'],
            'quitar_ingredientes.*' => ['integer'],
            'componentes' => ['nullable', 'array'],
            'componentes.*.id_presentacion' => ['nullable', 'integer', 'exists:presentaciones,id_presentacion'],
            'componentes.*.id_producto' => ['nullable', 'integer'],
            'componentes.*.comentario' => ['nullable', 'string', 'max:255'],
        ], [
            'comentario.max' => 'El comentario admite hasta 255 caracteres.',
        ]);

        $presentacion = Presentacion::query()->with('producto.gruposModificadores')->findOrFail($datos['id_presentacion']);

        return [$presentacion, ConfiguracionRenglon::desdeFormulario($presentacion->producto, $request->all()), (int) $datos['cantidad']];
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipoMovimiento;
use App\Enums\UnidadMedida;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Models\Ingrediente;
use App\Repositories\InventarioRepository;
use App\Services\Inventario\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Historial de movimientos de inventario y registro de entradas, salidas y ajustes manuales (solo gerente).
 * Los consumos, reversiones y mermas los genera el sistema al cobrar, revertir o cancelar una orden.
 */
class MovimientoInventarioController extends Controller
{
    public function __construct(
        private readonly InventarioService $inventario,
        private readonly InventarioRepository $repositorio,
    ) {}

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'id_ingrediente' => ['nullable', 'integer', 'exists:ingredientes,id_ingrediente'],
            'tipo' => ['nullable', Rule::enum(TipoMovimiento::class)],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        return view('admin.inventario.index', [
            'movimientos' => $this->repositorio->movimientos($filtros),
            'bajoMinimo' => $this->repositorio->bajoMinimo(),
            'ingredientes' => Ingrediente::query()->where('activo', true)->orderBy('nombre')->get(),
            'tipos' => TipoMovimiento::cases(),
            'tiposManuales' => [TipoMovimiento::Entrada, TipoMovimiento::Salida, TipoMovimiento::Ajuste],
            'unidades' => UnidadMedida::cases(),
            'filtros' => $filtros,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validateWithBag('movimiento', [
            'id_ingrediente' => ['required', 'integer', Rule::exists('ingredientes', 'id_ingrediente')->where('activo', true)],
            'tipo' => ['required', Rule::in([TipoMovimiento::Entrada->value, TipoMovimiento::Salida->value, TipoMovimiento::Ajuste->value])],
            'cantidad' => ['required', 'numeric', 'gt:0', 'max:9999999'],
            'unidad' => ['required', Rule::enum(UnidadMedida::class)],
            'sentido' => ['nullable', 'required_if:tipo,ajuste', Rule::in(['suma', 'resta'])],
            'motivo' => ['nullable', 'required_if:tipo,ajuste', 'string', 'max:255'],
        ]);

        $ingrediente = Ingrediente::findOrFail($datos['id_ingrediente']);

        try {
            $movimiento = $this->inventario->registrarManual(
                $request->user(),
                $ingrediente,
                TipoMovimiento::from($datos['tipo']),
                (string) $datos['cantidad'],
                $datos['unidad'],
                isset($datos['sentido']) ? $datos['sentido'] === 'suma' : null,
                $datos['motivo'] ?? null,
            );
        } catch (ReglaNegocioException $error) {
            return back()->withInput()->withErrors(['inventario' => $error->getMessage()], 'movimiento');
        }

        return redirect()->route('admin.inventario.index')
            ->with('estado', "{$movimiento->tipo->etiqueta()} registrada: {$ingrediente->nombre} queda en {$movimiento->stock_resultante} {$ingrediente->unidad_medida}.");
    }
}

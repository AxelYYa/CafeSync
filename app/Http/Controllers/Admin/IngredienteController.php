<?php

namespace App\Http\Controllers\Admin;

use App\Enums\TipoMovimiento;
use App\Enums\UnidadMedida;
use App\Http\Controllers\Controller;
use App\Models\Ingrediente;
use App\Services\Inventario\InventarioService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Catálogo de insumos del inventario (solo gerente): existencias, mínimo para la alerta de reabasto y estado.
 * Las existencias solo cambian con movimientos registrados (README RF-07); el alta puede registrar la existencia inicial
 * como una entrada para que quede en el historial.
 */
class IngredienteController extends Controller
{
    public function __construct(private readonly InventarioService $inventario) {}

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:80'],
            'alerta' => ['nullable', 'boolean'],
        ]);

        return view('admin.ingredientes.index', [
            'ingredientes' => Ingrediente::query()
                ->when($filtros['buscar'] ?? null, fn ($consulta, $texto) => $consulta->where('nombre', 'like', '%'.$texto.'%'))
                ->when($request->boolean('alerta'), fn ($consulta) => $consulta->bajoMinimo())
                ->orderByDesc('activo')
                ->orderBy('nombre')
                ->paginate(30)
                ->withQueryString(),
            'enAlerta' => Ingrediente::query()->bajoMinimo()->count(),
            'filtros' => $filtros,
        ]);
    }

    public function create(): View
    {
        return view('admin.ingredientes.create', ['unidades' => UnidadMedida::bases()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:100', Rule::unique('ingredientes', 'nombre')],
            'unidad_medida' => ['required', Rule::in(UnidadMedida::valoresBase())],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'existencia_inicial' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
        ]);

        $ingrediente = DB::transaction(function () use ($datos, $request): Ingrediente {
            $ingrediente = Ingrediente::create([
                'nombre' => trim($datos['nombre']),
                'unidad_medida' => $datos['unidad_medida'],
                'stock_actual' => 0,
                'stock_minimo' => $datos['stock_minimo'],
                'activo' => true,
            ]);

            if ((float) ($datos['existencia_inicial'] ?? 0) > 0) {
                $this->inventario->registrarManual(
                    $request->user(),
                    $ingrediente,
                    TipoMovimiento::Entrada,
                    (string) $datos['existencia_inicial'],
                    $datos['unidad_medida'],
                    null,
                    'Existencia inicial',
                );
            }

            return $ingrediente;
        });

        return redirect()->route('admin.ingredientes.index')->with('estado', "Insumo {$ingrediente->nombre} creado.");
    }

    public function edit(Ingrediente $ingrediente): View
    {
        return view('admin.ingredientes.edit', [
            'ingrediente' => $ingrediente->loadCount('detallesReceta'),
            'unidades' => UnidadMedida::bases(),
        ]);
    }

    public function update(Request $request, Ingrediente $ingrediente): RedirectResponse
    {
        $request->merge(['activo' => $request->boolean('activo')]);

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:100', Rule::unique('ingredientes', 'nombre')->ignore($ingrediente->id_ingrediente, 'id_ingrediente')],
            'stock_minimo' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'activo' => ['boolean'],
        ]);

        $ingrediente->update([
            'nombre' => trim($datos['nombre']),
            'stock_minimo' => $datos['stock_minimo'],
            'activo' => $datos['activo'],
        ]);

        return redirect()->route('admin.ingredientes.index')->with('estado', "Insumo {$ingrediente->nombre} actualizado.");
    }
}

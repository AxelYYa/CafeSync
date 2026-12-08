<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnidadMedida;
use App\Exceptions\ReglaNegocioException;
use App\Http\Controllers\Controller;
use App\Models\Ingrediente;
use App\Models\Presentacion;
use App\Models\Producto;
use App\Services\Recetas\RecetaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Recetas por presentación (solo gerente). Cada cambio guarda una versión nueva: las ventas anteriores conservan
 * la receta con la que se hicieron.
 */
class RecetaAdminController extends Controller
{
    public function __construct(private readonly RecetaService $recetas) {}

    public function edit(Request $request, Producto $producto): View
    {
        $producto->load(['presentaciones' => fn ($p) => $p->where('es_combo', false)->orderBy('orden'), 'presentaciones.recetaActiva.detalles.ingrediente', 'gruposModificadores']);
        $actual = $producto->presentaciones->firstWhere('id_presentacion', (int) $request->query('presentacion')) ?? $producto->presentaciones->first();

        return view('admin.productos.receta', [
            'producto' => $producto,
            'actual' => $actual,
            'ingredientes' => Ingrediente::query()->where('activo', true)->orderBy('nombre')->get(),
            'unidades' => UnidadMedida::cases(),
        ]);
    }

    public function update(Request $request, Producto $producto, Presentacion $presentacion): RedirectResponse
    {
        abort_unless($presentacion->id_producto === $producto->id_producto, 404);

        $datos = $request->validate([
            'instrucciones' => ['nullable', 'string', 'max:2000'],
            'lineas' => ['required', 'array', 'min:1', 'max:40'],
            'lineas.*.id_ingrediente' => ['nullable', 'integer', 'exists:ingredientes,id_ingrediente'],
            'lineas.*.cantidad' => ['nullable', 'required_with:lineas.*.id_ingrediente', 'numeric', 'gt:0', 'max:100000'],
            'lineas.*.unidad' => ['nullable', 'required_with:lineas.*.id_ingrediente', Rule::enum(UnidadMedida::class)],
            'lineas.*.removible' => ['nullable', 'boolean'],
            'lineas.*.id_grupo_sustitucion' => ['nullable', 'integer', Rule::in($producto->gruposModificadores()->pluck('grupos_modificadores.id_grupo')->all())],
        ], [
            'lineas.*.cantidad.required_with' => 'Cada ingrediente necesita su cantidad.',
            'lineas.*.id_grupo_sustitucion.in' => 'El grupo de sustitución debe ser uno de los que admite el producto.',
        ]);

        $lineas = collect($datos['lineas'])->filter(fn (array $linea) => filled($linea['id_ingrediente'] ?? null))->map(fn (array $linea) => [
            'id_ingrediente' => (int) $linea['id_ingrediente'],
            'cantidad' => (string) $linea['cantidad'],
            'unidad' => $linea['unidad'],
            'removible' => (bool) ($linea['removible'] ?? false),
            'id_grupo_sustitucion' => filled($linea['id_grupo_sustitucion'] ?? null) ? (int) $linea['id_grupo_sustitucion'] : null,
        ])->values()->all();

        try {
            $receta = $this->recetas->guardarVersionDePresentacion($presentacion, $datos['instrucciones'] ?? null, $lineas, $request->user());
        } catch (ReglaNegocioException $error) {
            throw ValidationException::withMessages(['receta' => $error->getMessage()]);
        }

        return redirect()->route('admin.recetas.edit', [$producto, 'presentacion' => $presentacion->id_presentacion])
            ->with('estado', "Receta de {$presentacion->nombre} guardada (versión {$receta->version}).");
    }
}

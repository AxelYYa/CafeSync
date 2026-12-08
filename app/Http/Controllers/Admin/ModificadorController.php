<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GrupoModificador;
use App\Models\OpcionModificador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Precios y disponibilidad de las personalizaciones reutilizables (solo gerente). Los consumos de cada opción
 * (por ejemplo, la receta de un cold foam) se definen en el catálogo base.
 */
class ModificadorController extends Controller
{
    public function index(): View
    {
        return view('admin.modificadores.index', [
            'grupos' => GrupoModificador::query()->with('opciones.consumos.ingrediente')->withCount('productos')->orderBy('orden')->get(),
        ]);
    }

    public function update(Request $request, GrupoModificador $grupo): RedirectResponse
    {
        $datos = $request->validate([
            'opciones' => ['required', 'array'],
            'opciones.*.nombre' => ['required', 'string', 'min:2', 'max:80'],
            'opciones.*.precio' => ['required', 'numeric', 'min:0', 'max:1000'],
            'opciones.*.activa' => ['nullable', 'boolean'],
        ], ['opciones.*.precio.required' => 'Cada opción necesita su precio (puede ser 0).']);

        $predeterminadas = DB::table('producto_grupo_modificador')->where('id_grupo', $grupo->id_grupo)->whereNotNull('id_opcion_predeterminada')->pluck('id_opcion_predeterminada')->map(fn ($id) => (int) $id)->all();

        DB::transaction(function () use ($grupo, $datos, $predeterminadas): void {
            foreach ($datos['opciones'] as $idOpcion => $campos) {
                $opcion = OpcionModificador::query()->where('id_grupo', $grupo->id_grupo)->findOrFail($idOpcion);

                if (in_array($opcion->id_opcion, $predeterminadas, true) && bccomp((string) $campos['precio'], '0', 2) !== 0) {
                    throw ValidationException::withMessages(["opciones.{$idOpcion}.precio" => "«{$opcion->nombre}» es la opción predeterminada de algún producto y debe costar $0."]);
                }

                $opcion->update(['nombre' => trim($campos['nombre']), 'precio' => $campos['precio'], 'activa' => (bool) ($campos['activa'] ?? false)]);
            }
        });

        return redirect()->route('admin.modificadores.index')->withFragment("grupo-{$grupo->clave}")->with('estado', "Opciones de {$grupo->nombre} guardadas.");
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlantillaTarea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Plantillas de tareas operativas (limpieza, reabasto, apertura…). Una plantilla se asigna después a un turno,
 * una zona o una persona. Las plantillas no se borran para conservar el historial de lo asignado.
 */
class PlantillaTareaController extends Controller
{
    public function index(): View
    {
        return view('admin.plantillas.index', [
            'plantillas' => PlantillaTarea::query()->withCount('asignaciones')->orderByDesc('activa')->orderBy('titulo')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.plantillas.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $plantilla = PlantillaTarea::create([...$this->validar($request, null), 'id_usuario_creador' => $request->user()->id_usuario]);

        return redirect()->route('admin.plantillas.index')->with('estado', "Plantilla «{$plantilla->titulo}» creada.");
    }

    public function edit(PlantillaTarea $plantilla): View
    {
        return view('admin.plantillas.edit', ['plantilla' => $plantilla]);
    }

    public function update(Request $request, PlantillaTarea $plantilla): RedirectResponse
    {
        $plantilla->update($this->validar($request, $plantilla));

        return redirect()->route('admin.plantillas.index')->with('estado', "Plantilla «{$plantilla->titulo}» actualizada.");
    }

    /**
     * @return array{titulo: string, descripcion: ?string, activa: bool}
     */
    private function validar(Request $request, ?PlantillaTarea $plantilla): array
    {
        $request->merge(['titulo' => trim((string) $request->input('titulo')), 'activa' => $request->boolean('activa', $plantilla === null)]);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'min:3', 'max:120', Rule::unique('plantillas_tareas', 'titulo')->ignore($plantilla?->id_plantilla, 'id_plantilla')],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'activa' => ['boolean'],
        ]);

        return ['titulo' => $datos['titulo'], 'descripcion' => $datos['descripcion'] ?? null, 'activa' => (bool) $datos['activa']];
    }
}

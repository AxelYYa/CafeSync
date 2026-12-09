<x-layouts.app titulo="Plantillas de tareas" descripcion="Tareas operativas reutilizables. Se asignan a un turno, una zona o una persona desde «Asignar tareas».">
    <x-slot:acciones>
        <a href="{{ route('admin.asignaciones.index') }}" class="btn btn-secundario"><x-icono nombre="tareas" /> Asignaciones</a>
        <a href="{{ route('admin.plantillas.create') }}" class="btn btn-acento"><x-icono nombre="mas" /> Nueva plantilla</a>
    </x-slot:acciones>

    @if ($plantillas->isEmpty())
        <x-vacio icono="tareas" titulo="Aún no hay plantillas">Crea la primera para poder asignarla.</x-vacio>
    @else
        <div class="tarjeta overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Tarea</th><th>Descripción</th><th class="text-right">Asignada</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @foreach ($plantillas as $plantilla)
                        <tr @class(['opacity-60' => ! $plantilla->activa])>
                            <td class="font-semibold">{{ $plantilla->titulo }}</td>
                            <td class="text-sm text-espresso-600">{{ $plantilla->descripcion ?? '—' }}</td>
                            <td class="text-right tabular-nums">{{ $plantilla->asignaciones_count }} vez(es)</td>
                            <td><span @class(['insignia', 'bg-emerald-100 text-emerald-800' => $plantilla->activa, 'bg-stone-200 text-stone-700' => ! $plantilla->activa])>{{ $plantilla->activa ? 'Activa' : 'Inactiva' }}</span></td>
                            <td class="text-right"><a href="{{ route('admin.plantillas.edit', $plantilla) }}" class="btn btn-fantasma">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.app>

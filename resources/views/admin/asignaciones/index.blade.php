<x-layouts.app titulo="Asignar tareas" descripcion="Tareas asignadas a turnos, zonas o personas. Aquí se revisa quién completó cada una y se reabre si hace falta." ancho="max-w-[100rem]">
    <x-slot:acciones>
        <a href="{{ route('admin.plantillas.index') }}" class="btn btn-secundario"><x-icono nombre="tareas" /> Plantillas</a>
        <a href="{{ route('admin.asignaciones.create') }}" class="btn btn-acento"><x-icono nombre="mas" /> Asignar tarea</a>
    </x-slot:acciones>

    <form method="GET" action="{{ route('admin.asignaciones.index') }}" class="tarjeta flex flex-wrap items-end gap-3 p-4">
        <div>
            <label for="estado" class="etiqueta">Estado</label>
            <select id="estado" name="estado" class="campo">
                <option value="">Todos</option>
                @foreach ($estados as $estado)
                    <option value="{{ $estado->value }}" @selected(($filtros['estado'] ?? null) === $estado->value)>{{ $estado->etiqueta() }}</option>
                @endforeach
            </select>
        </div>
        <x-campo nombre="fecha" etiqueta="Fecha límite" tipo="date" :valor="$filtros['fecha'] ?? null" />
        <button type="submit" class="btn btn-primario">Filtrar</button>
    </form>

    @if ($asignaciones->isEmpty())
        <x-vacio icono="tareas" titulo="Sin tareas asignadas">Asigna una plantilla a un turno, una zona o una persona.</x-vacio>
    @else
        <div class="tarjeta overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Tarea</th><th>Para</th><th>Fecha límite</th><th>Estado</th><th>Completada por</th><th></th></tr></thead>
                <tbody>
                    @foreach ($asignaciones as $asignacion)
                        <tr>
                            <td class="font-semibold">{{ $asignacion->plantilla->titulo }}</td>
                            <td class="text-sm">{{ collect([$asignacion->responsable?->nombre, $asignacion->turno ? 'Turno '.$asignacion->turno->nombre : null, $asignacion->estacion?->nombre])->filter()->join(' · ') }}</td>
                            <td class="font-mono text-sm">{{ $asignacion->fecha_limite?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td><span @class(['insignia', 'bg-emerald-100 text-emerald-800' => $asignacion->estaCompletada(), 'bg-amber-100 text-amber-800' => ! $asignacion->estaCompletada()])>{{ $asignacion->estado->etiqueta() }}</span></td>
                            <td class="text-sm">{{ $asignacion->completadaPor ? $asignacion->completadaPor->nombre.', '.$asignacion->completada_en->format('d/m H:i') : '—' }}</td>
                            <td class="text-right">
                                @if ($asignacion->estaCompletada())
                                    <form method="POST" action="{{ route('admin.asignaciones.reabrir', $asignacion) }}" data-enviar-una-vez>
                                        @csrf
                                        <button type="submit" class="btn btn-fantasma">Reabrir</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $asignaciones->links() }}
    @endif
</x-layouts.app>

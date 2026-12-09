<x-layouts.app titulo="Asignar tarea" descripcion="Elige la tarea y para quién es: un turno, una zona, una persona o una combinación." ancho="max-w-3xl">
    <form method="POST" action="{{ route('admin.asignaciones.store') }}" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        <section class="tarjeta flex flex-col gap-4 p-6">
            @error('asignacion')<p class="rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-800">{{ $message }}</p>@enderror
            @foreach ([
                'id_plantilla' => ['Tarea', $plantillas->pluck('titulo', 'id_plantilla'), false],
                'id_turno' => ['Turno', $turnos->mapWithKeys(fn ($turno) => [$turno->id_turno => $turno->nombre.' ('.substr($turno->hora_inicio, 0, 5).'–'.substr($turno->hora_fin, 0, 5).')']), true],
                'id_estacion' => ['Zona', $estaciones->pluck('nombre', 'id_estacion'), true],
                'id_usuario_asignado' => ['Responsable', $empleados->pluck('nombre', 'id_usuario'), true],
            ] as $campo => [$etiqueta, $opciones, $opcional])
                <div>
                    <label for="{{ $campo }}" class="etiqueta">{{ $etiqueta }} @if ($opcional)<span class="font-normal text-espresso-500">(opcional)</span>@endif</label>
                    <select id="{{ $campo }}" name="{{ $campo }}" class="campo" @if (! $opcional) required @endif>
                        @if ($opcional)<option value="">{{ $campo === 'id_usuario_asignado' ? 'Cualquiera del turno o zona' : 'Sin especificar' }}</option>@endif
                        @foreach ($opciones as $valor => $texto)
                            <option value="{{ $valor }}" @selected((string) old($campo) === (string) $valor)>{{ $texto }}</option>
                        @endforeach
                    </select>
                    @error($campo)<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
            @endforeach
            <div class="grid gap-4 sm:grid-cols-2">
                <x-campo nombre="fecha_limite" etiqueta="Fecha y hora límite" tipo="datetime-local" ayuda="Obligatoria si la tarea se repite." />
                <x-campo nombre="repetir_dias" etiqueta="Repetir durante (días)" tipo="number" min="1" :max="$maxDias" :valor="old('repetir_dias', 1)" required
                         :ayuda="'Crea una asignación por día con la misma hora límite (máximo '.$maxDias.').'" />
            </div>
        </section>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="btn btn-primario btn-lg">Asignar</button>
            <a href="{{ route('admin.asignaciones.index') }}" class="btn btn-secundario btn-lg">Cancelar</a>
        </div>
    </form>
</x-layouts.app>

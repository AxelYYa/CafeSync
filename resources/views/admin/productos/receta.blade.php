<x-layouts.app :titulo="'Receta de '.$producto->nombre" descripcion="Cada presentación tiene su receta. Al guardar se crea una versión nueva; las ventas anteriores conservan la suya." ancho="max-w-6xl">
    <x-slot:acciones>
        <a href="{{ route('admin.productos.edit', $producto) }}" class="btn btn-secundario">Datos del producto</a>
    </x-slot:acciones>

    @if ($producto->presentaciones->isEmpty())
        <x-vacio icono="receta" titulo="Sin presentaciones">Agrega primero una presentación con precio en los datos del producto.</x-vacio>
    @else
        <nav class="flex flex-wrap gap-2" aria-label="Presentaciones">
            @foreach ($producto->presentaciones as $presentacion)
                <a href="{{ route('admin.recetas.edit', [$producto, 'presentacion' => $presentacion->id_presentacion]) }}"
                   @class(['btn', 'btn-primario' => $presentacion->is($actual), 'btn-secundario' => ! $presentacion->is($actual)])>
                    {{ $presentacion->nombre }}
                    @if (! $presentacion->recetaActiva)<span class="insignia bg-red-100 text-red-800">Sin receta</span>@endif
                </a>
            @endforeach
        </nav>

        @error('receta')
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-900">{{ $message }}</div>
        @enderror

        @php
            $receta = $actual->recetaActiva;
            $lineas = collect(old('lineas', $receta?->detalles->sortBy('orden')->map(fn ($d) => [
                'id_ingrediente' => $d->id_ingrediente, 'cantidad' => rtrim(rtrim((string) $d->cantidad, '0'), '.'), 'unidad' => $d->ingrediente->unidad_medida,
                'removible' => $d->removible, 'id_grupo_sustitucion' => $d->id_grupo_sustitucion,
            ])->values()->all() ?? []))->concat(array_fill(0, 3, ['id_ingrediente' => '', 'cantidad' => '', 'unidad' => '', 'removible' => false, 'id_grupo_sustitucion' => null]));
        @endphp

        <form method="POST" action="{{ route('admin.recetas.update', [$producto, $actual]) }}" class="flex flex-col gap-6" data-enviar-una-vez>
            @csrf
            @method('PUT')
            <section class="tarjeta overflow-hidden">
                <header class="p-5">
                    <h2 class="font-bold">{{ $actual->nombre }} @if ($receta)<span class="text-sm font-normal text-espresso-500">· versión {{ $receta->version }}</span>@endif</h2>
                    <p class="text-sm text-espresso-600">Las cantidades se convierten a la unidad base del insumo. «Removible» permite al cliente quitarlo; el grupo de sustitución permite cambiarlo (por ejemplo, el tipo de leche o de pan).</p>
                </header>
                <div class="overflow-x-auto">
                    <table class="tabla w-full text-sm">
                        <thead><tr><th class="text-left">Insumo</th><th class="text-left">Cantidad</th><th class="text-left">Unidad</th><th class="text-left">Removible</th><th class="text-left">Se sustituye con</th></tr></thead>
                        <tbody>
                            @foreach ($lineas as $i => $linea)
                                <tr>
                                    <td>
                                        <select name="lineas[{{ $i }}][id_ingrediente]" class="campo min-w-56">
                                            <option value="">—</option>
                                            @foreach ($ingredientes as $ingrediente)
                                                <option value="{{ $ingrediente->id_ingrediente }}" @selected((int) $linea['id_ingrediente'] === $ingrediente->id_ingrediente)>{{ $ingrediente->nombre }} ({{ $ingrediente->unidad_medida }})</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input name="lineas[{{ $i }}][cantidad]" value="{{ $linea['cantidad'] }}" type="number" step="0.001" min="0" class="campo w-28" inputmode="decimal"></td>
                                    <td>
                                        <select name="lineas[{{ $i }}][unidad]" class="campo w-24">
                                            <option value="">—</option>
                                            @foreach ($unidades as $unidad)
                                                <option value="{{ $unidad->value }}" @selected($linea['unidad'] === $unidad->value)>{{ $unidad->value }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <input type="hidden" name="lineas[{{ $i }}][removible]" value="0">
                                        <input type="checkbox" name="lineas[{{ $i }}][removible]" value="1" class="size-5" @checked($linea['removible'])>
                                    </td>
                                    <td>
                                        <select name="lineas[{{ $i }}][id_grupo_sustitucion]" class="campo">
                                            <option value="">—</option>
                                            @foreach ($producto->gruposModificadores as $grupo)
                                                <option value="{{ $grupo->id_grupo }}" @selected((int) $linea['id_grupo_sustitucion'] === $grupo->id_grupo)>{{ $grupo->nombre }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('lineas.*.cantidad')<p class="px-5 pb-4 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                <p class="px-5 pb-4 text-xs text-espresso-500">¿Faltan filas? Guarda y vuelve a abrir: siempre aparecen tres vacías al final.</p>
            </section>

            <section class="tarjeta p-5">
                <label for="instrucciones" class="etiqueta">Pasos de preparación (uno por línea; se muestran en el Help Mode del KDS)</label>
                <textarea id="instrucciones" name="instrucciones" rows="5" maxlength="2000" class="campo">{{ old('instrucciones', $receta?->instrucciones) }}</textarea>
            </section>

            <div class="flex gap-3">
                <button type="submit" class="btn btn-primario btn-lg">Guardar receta de {{ $actual->nombre }}</button>
            </div>
        </form>
    @endif
</x-layouts.app>

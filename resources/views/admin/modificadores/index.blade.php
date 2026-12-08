<x-layouts.app titulo="Personalizaciones" descripcion="Opciones reutilizables del POS (leches, jarabes, toppings, proteínas…). Aquí se cambian su nombre, precio y disponibilidad; cada producto elige qué grupos admite en su ficha." ancho="max-w-6xl">
    <nav class="flex flex-wrap gap-2 text-sm" aria-label="Grupos">
        @foreach ($grupos as $grupo)
            <a href="#grupo-{{ $grupo->clave }}" class="btn btn-fantasma px-3 py-1">{{ $grupo->nombre }}</a>
        @endforeach
    </nav>

    @foreach ($grupos as $grupo)
        <section id="grupo-{{ $grupo->clave }}" class="tarjeta overflow-hidden">
            <header class="flex flex-wrap items-baseline justify-between gap-2 p-5">
                <h2 class="font-bold">{{ $grupo->nombre }}</h2>
                <span class="text-sm text-espresso-500">{{ $grupo->tipo->etiqueta() }} · lo usan {{ $grupo->productos_count }} producto(s)</span>
            </header>
            <form method="POST" action="{{ route('admin.modificadores.update', $grupo) }}" data-enviar-una-vez>
                @csrf
                @method('PUT')
                <div class="overflow-x-auto">
                    <table class="tabla w-full text-sm">
                        <thead><tr><th class="text-left">Opción</th><th class="text-left">Precio</th><th class="text-left">Consume</th><th class="text-left">Activa</th></tr></thead>
                        <tbody>
                            @foreach ($grupo->opciones as $opcion)
                                <tr>
                                    <td><input name="opciones[{{ $opcion->id_opcion }}][nombre]" value="{{ old("opciones.{$opcion->id_opcion}.nombre", $opcion->nombre) }}" maxlength="80" class="campo" required></td>
                                    <td>
                                        <input name="opciones[{{ $opcion->id_opcion }}][precio]" value="{{ old("opciones.{$opcion->id_opcion}.precio", $opcion->precio) }}" type="number" step="0.01" min="0" class="campo w-28" required>
                                        @error("opciones.{$opcion->id_opcion}.precio")<p class="mt-1 text-xs font-medium text-red-700">{{ $message }}</p>@enderror
                                    </td>
                                    <td class="text-espresso-600">{{ $opcion->consumos->map(fn ($c) => rtrim(rtrim((string) $c->cantidad, '0'), '.').' '.$c->ingrediente->unidad_medida.' '.$c->ingrediente->nombre)->join(', ') ?: ($opcion->factor !== null ? '× '.$opcion->factor.' de la receta' : '—') }}</td>
                                    <td>
                                        <input type="hidden" name="opciones[{{ $opcion->id_opcion }}][activa]" value="0">
                                        <input type="checkbox" name="opciones[{{ $opcion->id_opcion }}][activa]" value="1" class="size-5" @checked($opcion->activa)>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="p-4"><button type="submit" class="btn btn-secundario">Guardar {{ Str::lower($grupo->nombre) }}</button></div>
            </form>
        </section>
    @endforeach
</x-layouts.app>

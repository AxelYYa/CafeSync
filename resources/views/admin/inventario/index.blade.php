<x-layouts.app titulo="Inventario" descripcion="Movimientos de existencias: entradas, salidas y ajustes del gerente, y los consumos, reversiones y mermas que genera el cobro." ancho="max-w-[100rem]">
    <x-slot:acciones>
        <a href="{{ route('admin.ingredientes.index') }}" class="btn btn-secundario"><x-icono nombre="inventario" /> Ingredientes</a>
    </x-slot:acciones>

    @if ($bajoMinimo->isNotEmpty())
        <section class="tarjeta border-amber-300 bg-amber-50 p-5" aria-labelledby="titulo-alertas">
            <h2 id="titulo-alertas" class="font-bold text-amber-900">Reabastecer ({{ $bajoMinimo->count() }})</h2>
            <ul class="mt-2 flex flex-wrap gap-2 text-sm">
                @foreach ($bajoMinimo as $insumo)
                    <li class="insignia bg-white text-amber-900">{{ $insumo->nombre }}: {{ rtrim(rtrim((string) $insumo->stock_actual, '0'), '.') ?: '0' }} / {{ rtrim(rtrim((string) $insumo->stock_minimo, '0'), '.') }} {{ $insumo->unidad_medida }}</li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-[24rem_1fr]">
        <section class="tarjeta flex flex-col gap-4 p-5 xl:self-start" aria-labelledby="titulo-registrar">
            <h2 id="titulo-registrar" class="font-bold">Registrar movimiento</h2>
            <form method="POST" action="{{ route('admin.inventario.store') }}" class="flex flex-col gap-3" data-enviar-una-vez>
                @csrf
                <div>
                    <label for="ingrediente" class="etiqueta">Insumo</label>
                    <select id="ingrediente" name="id_ingrediente" class="campo" required>
                        @foreach ($ingredientes as $insumo)
                            <option value="{{ $insumo->id_ingrediente }}" @selected((int) old('id_ingrediente') === $insumo->id_ingrediente)>{{ $insumo->nombre }} ({{ $insumo->unidad_medida }})</option>
                        @endforeach
                    </select>
                </div>
                <fieldset class="grid grid-cols-3 gap-2">
                    <legend class="etiqueta">Tipo</legend>
                    @foreach ($tiposManuales as $tipo)
                        <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border-2 border-crema-200 text-sm font-bold has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10">
                            <input type="radio" name="tipo" value="{{ $tipo->value }}" class="sr-only" @checked(old('tipo', 'entrada') === $tipo->value)> {{ $tipo->etiqueta() }}
                        </label>
                    @endforeach
                </fieldset>
                <div class="grid grid-cols-[1fr_7rem] gap-2">
                    <x-campo nombre="cantidad" bolsa="movimiento" etiqueta="Cantidad" tipo="number" step="0.001" min="0.001" inputmode="decimal" required />
                    <div>
                        <label for="unidad" class="etiqueta">Unidad</label>
                        <select id="unidad" name="unidad" class="campo">
                            @foreach ($unidades as $unidad)
                                <option value="{{ $unidad->value }}" @selected(old('unidad', 'g') === $unidad->value)>{{ $unidad->value }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div>
                    <label for="sentido" class="etiqueta">Si es ajuste, ¿suma o resta?</label>
                    <select id="sentido" name="sentido" class="campo">
                        <option value="">—</option>
                        <option value="suma" @selected(old('sentido') === 'suma')>Suma existencias</option>
                        <option value="resta" @selected(old('sentido') === 'resta')>Resta existencias</option>
                    </select>
                    @error('sentido', 'movimiento')<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                </div>
                <x-campo nombre="motivo" bolsa="movimiento" etiqueta="Motivo (obligatorio en ajustes)" maxlength="255" placeholder="Ej. compra al proveedor, conteo físico" />
                @error('inventario', 'movimiento')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                <button type="submit" class="btn btn-primario">Registrar</button>
            </form>
        </section>

        <section class="flex flex-col gap-4" aria-labelledby="titulo-historial">
            <h2 id="titulo-historial" class="sr-only">Historial de movimientos</h2>
            <form method="GET" action="{{ route('admin.inventario.index') }}" class="tarjeta flex flex-wrap items-end gap-3 p-4">
                <div>
                    <label for="filtro-ingrediente" class="etiqueta">Insumo</label>
                    <select id="filtro-ingrediente" name="id_ingrediente" class="campo">
                        <option value="">Todos</option>
                        @foreach ($ingredientes as $insumo)
                            <option value="{{ $insumo->id_ingrediente }}" @selected((int) ($filtros['id_ingrediente'] ?? 0) === $insumo->id_ingrediente)>{{ $insumo->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filtro-tipo" class="etiqueta">Tipo</label>
                    <select id="filtro-tipo" name="tipo" class="campo">
                        <option value="">Todos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo->value }}" @selected(($filtros['tipo'] ?? null) === $tipo->value)>{{ $tipo->etiqueta() }}</option>
                        @endforeach
                    </select>
                </div>
                <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$filtros['desde'] ?? null" />
                <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$filtros['hasta'] ?? null" />
                <button type="submit" class="btn btn-primario">Filtrar</button>
            </form>

            @if ($movimientos->isEmpty())
                <x-vacio icono="inventario" titulo="Sin movimientos">No hay movimientos con ese filtro.</x-vacio>
            @else
                <div class="tarjeta overflow-x-auto">
                    <table class="tabla">
                        <thead><tr><th>Fecha</th><th>Insumo</th><th>Tipo</th><th class="text-right">Cantidad</th><th class="text-right">Queda</th><th>Origen</th></tr></thead>
                        <tbody>
                            @foreach ($movimientos as $movimiento)
                                <tr>
                                    <td class="font-mono text-sm">{{ $movimiento->fecha_movimiento->format('d/m/Y H:i') }}</td>
                                    <td class="font-semibold">{{ $movimiento->ingrediente->nombre }}</td>
                                    <td>{{ $movimiento->tipo->etiqueta() }}</td>
                                    <td @class(['text-right tabular-nums', 'text-emerald-700' => $movimiento->incrementa, 'text-red-700' => ! $movimiento->incrementa])>
                                        {{ $movimiento->incrementa ? '+' : '−' }}{{ rtrim(rtrim((string) $movimiento->cantidad, '0'), '.') }} {{ $movimiento->ingrediente->unidad_medida }}
                                    </td>
                                    <td class="text-right tabular-nums">{{ rtrim(rtrim((string) $movimiento->stock_resultante, '0'), '.') ?: '0' }}</td>
                                    <td class="text-sm">
                                        @if ($movimiento->detalleOrden?->orden)
                                            Orden {{ $movimiento->detalleOrden->orden->folio }}
                                        @else
                                            {{ $movimiento->usuario?->nombre ?? 'Sistema' }}@if ($movimiento->motivo) · {{ $movimiento->motivo }}@endif
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                {{ $movimientos->links() }}
            @endif
        </section>
    </div>
</x-layouts.app>

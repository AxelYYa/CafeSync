@php($moneda = fn ($valor) => '$'.number_format((float) $valor, 2))

<x-layouts.app titulo="Reporte de ventas" descripcion="Ventas cerradas por periodo, canal y producto. Se exporta a CSV para abrirlo en Excel." ancho="max-w-[100rem]">
    <x-slot:acciones>
        <a href="{{ route('admin.reportes.ventas.exportar', ['desde' => $resumen['desde']->toDateString(), 'hasta' => $resumen['hasta']->toDateString()]) }}" class="btn btn-secundario"><x-icono nombre="reporte" /> Exportar CSV</a>
    </x-slot:acciones>

    <form method="GET" action="{{ route('admin.reportes.ventas') }}" class="tarjeta flex flex-wrap items-end gap-3 p-4">
        <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$resumen['desde']->toDateString()" />
        <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$resumen['hasta']->toDateString()" />
        <button type="submit" class="btn btn-primario">Consultar</button>
    </form>

    <section class="grid gap-4 sm:grid-cols-3" aria-label="Totales del periodo">
        @foreach (['Ventas cerradas' => $moneda($resumen['total']), 'Órdenes' => $resumen['ordenes'], 'Ticket promedio' => $moneda($resumen['ticket_promedio'])] as $etiqueta => $valor)
            <article class="tarjeta p-5">
                <p class="text-sm font-semibold text-espresso-600">{{ $etiqueta }}</p>
                <p class="text-3xl font-bold tabular-nums">{{ $valor }}</p>
            </article>
        @endforeach
    </section>

    @if ($resumen['ordenes'] === 0)
        <x-vacio icono="reporte" titulo="Sin ventas cerradas">Del {{ $resumen['desde']->format('d/m/Y') }} al {{ $resumen['hasta']->format('d/m/Y') }}.</x-vacio>
    @else
        <div class="grid gap-6 xl:grid-cols-2">
            <section class="tarjeta overflow-x-auto" aria-labelledby="titulo-canal">
                <h2 id="titulo-canal" class="p-5 font-bold">Por canal</h2>
                <table class="tabla">
                    <thead><tr><th>Canal</th><th class="text-right">Órdenes</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @foreach ($resumen['por_canal'] as $fila)
                            <tr><td>{{ $fila['canal'] }}</td><td class="text-right tabular-nums">{{ $fila['ordenes'] }}</td><td class="text-right tabular-nums">{{ $moneda($fila['total']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
            <section class="tarjeta overflow-x-auto" aria-labelledby="titulo-producto">
                <h2 id="titulo-producto" class="p-5 font-bold">Por producto</h2>
                <table class="tabla">
                    <thead><tr><th>Producto</th><th class="text-right">Unidades</th><th class="text-right">Total</th></tr></thead>
                    <tbody>
                        @foreach ($resumen['por_producto'] as $fila)
                            <tr><td>{{ $fila['producto'] }}</td><td class="text-right tabular-nums">{{ $fila['unidades'] }}</td><td class="text-right tabular-nums">{{ $moneda($fila['total']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </section>
        </div>

        <section class="tarjeta overflow-x-auto" aria-labelledby="titulo-ordenes">
            <h2 id="titulo-ordenes" class="p-5 font-bold">Órdenes cerradas</h2>
            <table class="tabla">
                <thead><tr><th>Folio</th><th>Cerrada</th><th>Canal</th><th>Cajero</th><th class="text-right">Total</th></tr></thead>
                <tbody>
                    @foreach ($ordenes as $orden)
                        <tr>
                            <td class="font-mono"><a href="{{ route('ordenes.show', $orden) }}" class="font-bold hover:text-caramelo-700">{{ $orden->folio }}</a></td>
                            <td class="font-mono text-sm">{{ $orden->cerrada_en->format('d/m/Y H:i') }}</td>
                            <td>{{ $orden->canal_origen->etiqueta() }}</td>
                            <td>{{ $orden->usuario?->nombre ?? '—' }}</td>
                            <td class="text-right tabular-nums">{{ $moneda($orden->total) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</x-layouts.app>

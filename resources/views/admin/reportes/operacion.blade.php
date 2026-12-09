<x-layouts.app titulo="Reporte de operación" descripcion="Movimientos de inventario por insumo y tiempos de preparación (de la captura de la orden a «lista») en el periodo." ancho="max-w-[100rem]">
    <form method="GET" action="{{ route('admin.reportes.operacion') }}" class="tarjeta flex flex-wrap items-end gap-3 p-4">
        <x-campo nombre="desde" etiqueta="Desde" tipo="date" :valor="$desde->toDateString()" />
        <x-campo nombre="hasta" etiqueta="Hasta" tipo="date" :valor="$hasta->toDateString()" />
        <button type="submit" class="btn btn-primario">Consultar</button>
    </form>

    <section class="flex flex-col gap-4" aria-labelledby="titulo-tiempos">
        <h2 id="titulo-tiempos" class="text-lg font-bold">Tiempos de preparación</h2>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            @foreach (['Órdenes listas' => $tiempos['ordenes'], 'Promedio' => $tiempos['promedio'], 'Mediana' => $tiempos['mediana'], 'Máximo' => $tiempos['maximo']] as $etiqueta => $valor)
                <article class="tarjeta p-5">
                    <p class="text-sm font-semibold text-espresso-600">{{ $etiqueta }}</p>
                    <p class="text-3xl font-bold tabular-nums">{{ $valor === null ? '—' : ($etiqueta === 'Órdenes listas' ? $valor : $valor.' min') }}</p>
                </article>
            @endforeach
        </div>
        @if ($tiempos['ordenes'] > 0)
            <div class="grid gap-6 xl:grid-cols-2">
                @foreach (['por_canal' => ['Por canal', 'canal'], 'por_dia' => ['Por día', 'dia']] as $clave => [$titulo, $campo])
                    <div class="tarjeta overflow-x-auto">
                        <table class="tabla">
                            <caption class="p-4 text-left font-bold">{{ $titulo }}</caption>
                            <thead><tr><th>{{ $campo === 'canal' ? 'Canal' : 'Día' }}</th><th class="text-right">Órdenes</th><th class="text-right">Promedio</th></tr></thead>
                            <tbody>
                                @foreach ($tiempos[$clave] as $fila)
                                    <tr><td>{{ $fila[$campo] }}</td><td class="text-right tabular-nums">{{ $fila['ordenes'] }}</td><td class="text-right tabular-nums">{{ $fila['promedio'] }} min</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <section class="flex flex-col gap-4" aria-labelledby="titulo-inventario">
        <h2 id="titulo-inventario" class="text-lg font-bold">Inventario del periodo</h2>
        @if (empty($inventario))
            <x-vacio icono="inventario" titulo="Sin movimientos">No hubo movimientos de inventario del {{ $desde->format('d/m/Y') }} al {{ $hasta->format('d/m/Y') }}.</x-vacio>
        @else
            <div class="tarjeta overflow-x-auto">
                <table class="tabla">
                    <thead><tr><th>Insumo</th><th class="text-right">Entradas</th><th class="text-right">Consumo por venta</th><th class="text-right">Merma</th><th class="text-right">Salidas</th><th class="text-right">Ajustes</th><th class="text-right">Reversiones</th><th class="text-right">Existencia actual</th></tr></thead>
                    <tbody>
                        @foreach ($inventario as $fila)
                            <tr>
                                <td class="font-semibold">{{ $fila['insumo'] }} <span class="text-sm font-normal text-espresso-500">({{ $fila['unidad'] }})</span></td>
                                @foreach (['entradas', 'consumo', 'merma', 'salidas', 'ajustes', 'reversiones'] as $columna)
                                    <td class="text-right tabular-nums">{{ $fila[$columna] }}</td>
                                @endforeach
                                <td @class(['text-right font-bold tabular-nums', 'text-amber-700' => $fila['bajo_minimo']])>{{ $fila['existencia'] }}@if ($fila['bajo_minimo']) <span class="insignia bg-amber-100 text-amber-800">Reabastecer</span>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>

<x-layouts.app titulo="Monitoreo" :descripcion="'CaféSync '.config('app.version').' · Estado de la aplicación, bitácora de seguridad de las últimas 24 horas y operación del día. Se actualiza al recargar la página.'" ancho="max-w-[100rem]">
    @php($moneda = fn ($valor) => '$'.number_format((float) $valor, 2))

    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Salud de la aplicación">
        <article @class(['tarjeta p-5', 'border-red-300 bg-red-50' => ! $baseDeDatos['ok']])>
            <p class="text-sm font-semibold text-espresso-600">Base de datos</p>
            <p class="text-2xl font-bold">{{ $baseDeDatos['ok'] ? 'Conectada' : 'Sin conexión' }}</p>
            <p class="text-sm text-espresso-500">{{ $baseDeDatos['motor'] }}@if ($baseDeDatos['milisegundos'] !== null) · {{ $baseDeDatos['milisegundos'] }} ms @endif</p>
        </article>
        <article @class(['tarjeta p-5', 'border-amber-300 bg-amber-50' => $respaldo['atrasado']])>
            <p class="text-sm font-semibold text-espresso-600">Último respaldo</p>
            <p class="text-2xl font-bold">{{ $respaldo['fecha']?->diffForHumans() ?? 'Ninguno' }}</p>
            <p class="text-sm text-espresso-500">
                @if ($respaldo['archivo']){{ $respaldo['archivo'] }} · {{ $respaldo['kilobytes'] }} KB · {{ $respaldo['total'] }} guardado(s)@else Ejecuta <code>php artisan cafesync:respaldar</code>@endif
            </p>
            @if ($respaldo['atrasado'])<p class="mt-1 text-sm font-semibold text-amber-800">Atrasado: revisa que el programador esté activo.</p>@endif
        </article>
        <article @class(['tarjeta p-5', 'border-red-300 bg-red-50' => $errores['errores'] > 0])>
            <p class="text-sm font-semibold text-espresso-600">Errores registrados hoy</p>
            <p class="text-2xl font-bold">{{ $errores['errores'] }}</p>
            <p class="text-sm text-espresso-500">{{ $errores['archivo'] ?? 'Sin archivo de log hoy' }}</p>
        </article>
        <article @class(['tarjeta p-5', 'border-amber-300 bg-amber-50' => $seguridad['alertas'] > 0])>
            <p class="text-sm font-semibold text-espresso-600">Alertas de seguridad (24 h)</p>
            <p class="text-2xl font-bold">{{ $seguridad['alertas'] }}</p>
            <p class="text-sm text-espresso-500">Accesos fallidos, bloqueos, códigos incorrectos y accesos denegados</p>
        </article>
    </section>

    <section class="tarjeta p-5" aria-labelledby="titulo-operacion">
        <h2 id="titulo-operacion" class="font-bold">Operación de hoy</h2>
        <dl class="mt-3 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ([
                'Órdenes cobradas' => $operacion['ordenes_cobradas'],
                'Ventas cobradas' => $moneda($operacion['ventas']),
                'Órdenes canceladas' => $operacion['canceladas'],
                'Tiempo promedio hasta «lista»' => $operacion['minutos_preparacion'] !== null ? $operacion['minutos_preparacion'].' min' : '—',
            ] as $etiqueta => $valor)
                <div class="rounded-xl bg-crema-50 p-3">
                    <dt class="text-xs font-semibold text-espresso-600">{{ $etiqueta }}</dt>
                    <dd class="text-xl font-bold tabular-nums">{{ $valor }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    <div class="grid gap-6 xl:grid-cols-[22rem_minmax(0,1fr)]">
        <section class="tarjeta p-5" aria-labelledby="titulo-tipos">
            <h2 id="titulo-tipos" class="font-bold">Eventos de seguridad (24 h)</h2>
            <ul class="mt-3 divide-y divide-crema-200 text-sm">
                @foreach (\App\Enums\TipoEventoSeguridad::cases() as $tipo)
                    <li class="flex justify-between py-2">
                        <span @class(['font-semibold text-amber-800' => $tipo->esAlerta() && ($seguridad['por_tipo'][$tipo->value] ?? 0) > 0])>{{ $tipo->etiqueta() }}</span>
                        <span class="font-bold tabular-nums">{{ $seguridad['por_tipo'][$tipo->value] ?? 0 }}</span>
                    </li>
                @endforeach
            </ul>
            @if ($errores['ultimos'] !== [])
                <h3 class="mt-5 font-bold">Últimos errores</h3>
                <ul class="mt-2 flex flex-col gap-2 text-xs">
                    @foreach ($errores['ultimos'] as $linea)
                        <li class="rounded-lg bg-red-50 p-2 font-mono break-all text-red-900">{{ $linea }}</li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="tarjeta overflow-hidden" aria-labelledby="titulo-bitacora">
            <h2 id="titulo-bitacora" class="p-5 font-bold">Bitácora de seguridad (últimos 30 eventos)</h2>
            @if ($seguridad['recientes']->isEmpty())
                <p class="px-5 pb-5 text-sm text-espresso-500">Sin eventos registrados.</p>
            @else
                <div class="overflow-x-auto">
                    <table class="tabla w-full text-sm">
                        <thead><tr><th class="text-left">Fecha</th><th class="text-left">Evento</th><th class="text-left">Usuario</th><th class="text-left">IP</th><th class="text-left">Detalle</th></tr></thead>
                        <tbody>
                            @foreach ($seguridad['recientes'] as $evento)
                                <tr>
                                    <td class="whitespace-nowrap">{{ $evento->created_at->format('d/m H:i:s') }}</td>
                                    <td @class(['font-semibold', 'text-amber-800' => $evento->tipo->esAlerta()])>{{ $evento->tipo->etiqueta() }}</td>
                                    <td>{{ $evento->usuario?->nombre ?? $evento->identificador ?? '—' }}</td>
                                    <td class="font-mono text-xs">{{ $evento->ip }}</td>
                                    <td class="text-xs text-espresso-600">{{ collect($evento->detalle ?? [])->map(fn ($valor, $clave) => $clave.': '.(is_bool($valor) ? ($valor ? 'sí' : 'no') : $valor))->join(' · ') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>

    <p class="text-sm text-espresso-500">Archivos de log: <code>storage/logs/laravel-AAAA-MM-DD.log</code> (errores, 14 días) y <code>storage/logs/seguridad-AAAA-MM-DD.log</code> (accesos, 90 días). Verificación de disponibilidad para monitores externos: <code>{{ url('/up') }}</code>.</p>
</x-layouts.app>

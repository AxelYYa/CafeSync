<x-layouts.app titulo="Caja" descripcion="Registro de lo que entra y sale de la caja durante el turno. CaféSync no se conecta con el cajón ni con la terminal bancaria: los montos los captura el personal.">
    @php($moneda = fn ($valor) => ((float) $valor < 0 ? '-' : '').'$'.number_format(abs((float) $valor), 2))

    @if (! $abierta)
        <section class="tarjeta max-w-xl p-6">
            <h2 class="text-lg font-bold">Abrir caja</h2>
            <p class="text-sm text-espresso-600">Cuenta el efectivo con el que empieza el turno. Sin caja abierta no se puede cobrar en el POS.</p>
            <form method="POST" action="{{ route('caja.abrir') }}" class="mt-4 flex flex-wrap items-end gap-3" data-enviar-una-vez>
                @csrf
                <div class="w-48">
                    <x-campo nombre="monto_inicial" bolsa="apertura" etiqueta="Fondo inicial" tipo="number" step="0.01" min="0" inputmode="decimal" required />
                </div>
                <button type="submit" class="btn btn-acento btn-lg">Abrir caja</button>
            </form>
            @error('caja', 'apertura')<p class="mt-2 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        </section>
    @else
        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_24rem]">
            <section class="tarjeta p-6">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 class="text-lg font-bold">Caja abierta</h2>
                    <span class="text-sm text-espresso-600">Desde {{ $abierta->abierta_en->format('d/m/Y H:i') }} · {{ $abierta->usuarioApertura->nombre }}</span>
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ([
                        'Fondo inicial' => $resumen['inicial'],
                        'Ventas en efectivo' => $resumen['ventas_efectivo'],
                        'Ventas con tarjeta' => $resumen['ventas_tarjeta'],
                        'Entradas' => $resumen['entradas'],
                        'Salidas' => $resumen['salidas'],
                        'Efectivo esperado' => $resumen['esperado'],
                    ] as $etiqueta => $valor)
                        <div class="rounded-xl bg-crema-50 p-3">
                            <dt class="text-xs font-semibold text-espresso-600">{{ $etiqueta }}</dt>
                            <dd class="text-xl font-bold tabular-nums">{{ $moneda($valor) }}</dd>
                        </div>
                    @endforeach
                </dl>
                <p class="mt-3 text-sm text-espresso-600">{{ $resumen['ventas'] }} venta(s) cobrada(s) en este turno. <a href="{{ route('caja.corte', $abierta) }}" class="font-semibold underline">Ver corte parcial</a></p>

                <h3 class="mt-6 font-bold">Movimientos de efectivo</h3>
                @if ($abierta->movimientos->isEmpty())
                    <p class="text-sm text-espresso-500">Sin movimientos.</p>
                @else
                    <ul class="mt-2 divide-y divide-crema-200 text-sm">
                        @foreach ($abierta->movimientos as $movimiento)
                            <li class="flex justify-between gap-3 py-2">
                                <span>{{ $movimiento->tipo->etiqueta() }}: {{ $movimiento->motivo }} <span class="text-espresso-500">· {{ $movimiento->usuario->nombre }}, {{ $movimiento->created_at->format('H:i') }}</span></span>
                                <span class="font-semibold tabular-nums">{{ $movimiento->tipo === \App\Enums\TipoMovimientoCaja::Salida ? '−' : '+' }}{{ $moneda($movimiento->monto) }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            <div class="flex flex-col gap-6">
                <section class="tarjeta p-6">
                    <h2 class="font-bold">Registrar entrada o salida</h2>
                    <form method="POST" action="{{ route('caja.movimiento') }}" class="mt-3 flex flex-col gap-3" data-enviar-una-vez>
                        @csrf
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Enums\TipoMovimientoCaja::cases() as $tipo)
                                <label class="flex min-h-11 cursor-pointer items-center justify-center rounded-xl border-2 border-crema-200 text-sm font-bold has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10">
                                    <input type="radio" name="tipo" value="{{ $tipo->value }}" class="sr-only" @checked(old('tipo', 'salida') === $tipo->value)> {{ $tipo === \App\Enums\TipoMovimientoCaja::Entrada ? 'Entrada' : 'Salida' }}
                                </label>
                            @endforeach
                        </div>
                        <x-campo nombre="monto" bolsa="movimiento" etiqueta="Monto" tipo="number" step="0.01" min="0.01" inputmode="decimal" required />
                        <x-campo nombre="motivo" bolsa="movimiento" etiqueta="Motivo" placeholder="Ej. pago al proveedor de leche" required maxlength="255" />
                        @error('caja', 'movimiento')<p class="text-sm font-medium text-red-700">{{ $message }}</p>@enderror
                        <button type="submit" class="btn btn-secundario">Registrar</button>
                    </form>
                </section>

                <section class="tarjeta p-6">
                    <h2 class="font-bold">Cerrar caja</h2>
                    <p class="text-sm text-espresso-600">Cuenta el efectivo del cajón. Debería haber <strong>{{ $moneda($resumen['esperado']) }}</strong>.</p>
                    <form method="POST" action="{{ route('caja.cerrar') }}" class="mt-3 flex flex-col gap-3" data-enviar-una-vez
                          data-confirmar="¿Cerrar la caja? Después ya no se podrá cobrar hasta abrir otra.">
                        @csrf
                        <x-campo nombre="efectivo_contado" bolsa="cierre" etiqueta="Efectivo contado" tipo="number" step="0.01" min="0" inputmode="decimal" required />
                        <x-campo nombre="nota_cierre" bolsa="cierre" etiqueta="Nota (opcional)" maxlength="500" />
                        <button type="submit" class="btn btn-acento">Cerrar caja y ver corte</button>
                    </form>
                </section>
            </div>
        </div>
    @endif

    <section class="tarjeta overflow-hidden">
        <h2 class="p-5 font-bold">Cortes anteriores</h2>
        @if ($historial->isEmpty())
            <p class="px-5 pb-5 text-sm text-espresso-500">Todavía no hay cortes.</p>
        @else
            <div class="overflow-x-auto">
                <table class="tabla w-full text-sm">
                    <thead><tr><th class="text-left">Corte</th><th class="text-left">Turno</th><th class="text-right">Esperado</th><th class="text-right">Contado</th><th class="text-right">Diferencia</th><th class="text-right">Tarjeta</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($historial as $sesion)
                            <tr>
                                <td>#{{ $sesion->id_sesion_caja }}</td>
                                <td>{{ $sesion->abierta_en->format('d/m H:i') }} – {{ $sesion->cerrada_en->format('d/m H:i') }}</td>
                                <td class="text-right tabular-nums">{{ $moneda($sesion->efectivo_esperado) }}</td>
                                <td class="text-right tabular-nums">{{ $moneda($sesion->efectivo_contado) }}</td>
                                <td @class(['text-right font-semibold tabular-nums', 'text-red-700' => (float) $sesion->diferencia < 0, 'text-emerald-700' => (float) $sesion->diferencia > 0])>{{ $moneda($sesion->diferencia) }}</td>
                                <td class="text-right tabular-nums">{{ $moneda($sesion->total_tarjeta) }}</td>
                                <td class="text-right"><a href="{{ route('caja.corte', $sesion) }}" class="font-semibold underline">Ver</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
</x-layouts.app>

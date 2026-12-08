{{-- Panel de la orden abierta. Se reemplaza completo después de cada acción del POS. --}}
@php
    $renglones = $orden?->detalles->whereNull('id_detalle_padre')->sortBy('id_detalle_orden') ?? collect();
    $canalActual = $orden?->canal_origen?->value ?? 'mostrador';
@endphp

<div class="tarjeta flex flex-col" data-orden="{{ $orden?->id_orden }}"
     @if ($orden) data-url-actualizar="{{ route('pos.orden.actualizar', $orden) }}" data-url-cancelar="{{ route('pos.orden.cancelar', $orden) }}" @endif>
    <div class="border-b border-crema-200 p-5">
        <div class="flex items-baseline justify-between gap-2">
            <h2 class="text-lg font-bold">Orden actual</h2>
            @if ($orden)
                <span class="font-mono text-sm text-espresso-500">{{ $orden->folio }}</span>
            @endif
        </div>

        <fieldset class="mt-4">
            <legend class="etiqueta">Canal de origen</legend>
            <div class="grid grid-cols-3 gap-2">
                @foreach ($canales as $canal)
                    <label class="flex min-h-16 cursor-pointer flex-col items-center justify-center gap-1 rounded-xl border-2 border-crema-200 bg-white text-xs font-bold transition has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10 hover:bg-crema-100">
                        <input type="radio" name="canal_origen" value="{{ $canal->value }}" class="sr-only" data-canal @checked($canalActual === $canal->value)>
                        <x-icono :nombre="$canal->icono()" clase="size-6" />
                        {{ $canal->etiqueta() }}
                    </label>
                @endforeach
            </div>
        </fieldset>
    </div>

    <div class="max-h-[45vh] min-h-40 overflow-y-auto p-3 xl:max-h-[calc(100dvh-30rem)]">
        @if ($renglones->isEmpty())
            <p class="px-2 py-10 text-center text-sm text-espresso-500">Toca un producto del catálogo para empezar.</p>
        @else
            <ul class="flex flex-col gap-2">
                @foreach ($renglones as $renglon)
                    @php($pendiente = $renglon->estado_preparacion === \App\Enums\EstadoPreparacion::Pendiente && $renglon->componentes->every(fn ($c) => $c->estado_preparacion === \App\Enums\EstadoPreparacion::Pendiente))
                    <li class="rounded-xl bg-crema-50 p-3" data-renglon="{{ $renglon->id_detalle_orden }}">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold">{{ $renglon->cantidad }} × {{ $renglon->nombre_producto_snapshot }}
                                    @if ($renglon->nombre_presentacion_snapshot)<span class="font-normal text-espresso-600">· {{ $renglon->nombre_presentacion_snapshot }}</span>@endif
                                </p>
                                @include('pos._modificadores', ['renglon' => $renglon])
                                @foreach ($renglon->componentes as $componente)
                                    <p class="mt-1 text-sm font-semibold text-espresso-700">↳ {{ $componente->nombre_producto_snapshot }} · {{ $componente->nombre_presentacion_snapshot }}
                                        @if ((float) $componente->precio_unitario > 0)<span class="font-normal">(+${{ number_format((float) $componente->precio_unitario, 2) }})</span>@endif
                                    </p>
                                    <div class="pl-4">@include('pos._modificadores', ['renglon' => $componente])</div>
                                @endforeach
                            </div>
                            <span class="shrink-0 font-bold tabular-nums">${{ number_format((float) $renglon->subtotal, 2) }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <x-estado :estado="$renglon->estado_preparacion" />
                            @if ($pendiente)
                                <div class="flex gap-1">
                                    <button type="button" class="btn btn-fantasma px-3 py-1 text-sm" data-editar-renglon
                                            data-url-personalizar="{{ route('pos.personalizar', ['producto' => $renglon->id_producto, 'detalle' => $renglon->id_detalle_orden]) }}"
                                            data-url-guardar="{{ route('pos.orden.renglones.update', [$orden, $renglon]) }}">Editar</button>
                                    <button type="button" class="btn btn-fantasma px-3 py-1 text-sm text-red-700" data-quitar-renglon
                                            data-url="{{ route('pos.orden.renglones.destroy', [$orden, $renglon]) }}"
                                            aria-label="Quitar {{ $renglon->nombre_producto_snapshot }}"><x-icono nombre="basura" clase="size-4" /></button>
                                </div>
                            @else
                                <span class="text-xs text-espresso-500">Ya se está preparando</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="flex flex-col gap-4 border-t border-crema-200 p-5">
        @if ($orden)
            <div>
                <label for="nota-orden" class="etiqueta">Nota general de la orden <span class="font-normal text-espresso-500">(opcional)</span></label>
                <textarea id="nota-orden" rows="2" maxlength="500" class="campo" placeholder="Ej. el cliente espera en la mesa 4" data-nota-orden>{{ $orden->nota }}</textarea>
            </div>
        @endif
        <div class="flex items-baseline justify-between">
            <span class="text-sm font-semibold text-espresso-600">{{ $renglones->sum('cantidad') }} producto(s)</span>
            <span class="text-3xl font-bold tabular-nums">${{ number_format((float) ($orden?->total ?? 0), 2) }}</span>
        </div>
        <p class="-mt-2 text-xs text-espresso-500">Total calculado por el servidor con los precios vigentes. El cobro se hace aquí mismo al terminar de capturar.</p>
        @if ($orden)
            <button type="button" class="btn btn-secundario" data-cancelar-orden
                    data-confirmar="¿Cancelar la orden {{ $orden->folio }}? Se quitará de las pantallas de preparación.">Cancelar orden</button>
        @endif
    </div>
</div>

{{-- Panel de la orden abierta. Se reemplaza completo después de cada acción del POS. --}}
@php
    $renglones = $orden?->detalles->whereNull('id_detalle_padre')->sortBy('id_detalle_orden') ?? collect();
    $canalActual = $orden?->canal_origen?->value ?? 'mostrador';
    $pagada = $orden?->pagada_en !== null;
    $cajaAbierta ??= false;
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
                        <input type="radio" name="canal_origen" value="{{ $canal->value }}" class="sr-only" data-canal @checked($canalActual === $canal->value) @disabled($pagada)>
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
                            @if ($pendiente && ! $pagada)
                                <div class="flex gap-1">
                                    <button type="button" class="btn btn-fantasma px-3 py-1 text-sm" data-editar-renglon
                                            data-url-personalizar="{{ route('pos.personalizar', ['producto' => $renglon->id_producto, 'detalle' => $renglon->id_detalle_orden]) }}"
                                            data-url-guardar="{{ route('pos.orden.renglones.update', [$orden, $renglon]) }}">Editar</button>
                                    <button type="button" class="btn btn-fantasma px-3 py-1 text-sm text-red-700" data-quitar-renglon
                                            data-url="{{ route('pos.orden.renglones.destroy', [$orden, $renglon]) }}"
                                            aria-label="Quitar {{ $renglon->nombre_producto_snapshot }}"><x-icono nombre="basura" clase="size-4" /></button>
                                </div>
                            @elseif (! $pagada)
                                <span class="text-xs text-espresso-500">Ya se está preparando</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="flex flex-col gap-4 border-t border-crema-200 p-5">
        @if ($orden && ! $pagada)
            <div>
                <label for="nota-orden" class="etiqueta">Nota general de la orden <span class="font-normal text-espresso-500">(opcional)</span></label>
                <textarea id="nota-orden" rows="2" maxlength="500" class="campo" placeholder="Ej. el cliente espera en la mesa 4" data-nota-orden>{{ $orden->nota }}</textarea>
            </div>
        @endif
        <div class="flex items-baseline justify-between">
            <span class="text-sm font-semibold text-espresso-600">{{ $renglones->sum('cantidad') }} producto(s)</span>
            <span class="text-3xl font-bold tabular-nums" data-total-orden="{{ $orden?->total ?? '0.00' }}">${{ number_format((float) ($orden?->total ?? 0), 2) }}</span>
        </div>

        @if ($pagada)
            <div class="rounded-2xl bg-emerald-50 p-4 text-emerald-900">
                <p class="font-bold">Orden cobrada · {{ $orden->pago->metodo->etiqueta() }}</p>
                @if ($orden->pago->cambio !== null)
                    <p class="text-sm">Recibido ${{ number_format((float) $orden->pago->monto_recibido, 2) }} · <strong>Cambio ${{ number_format((float) $orden->pago->cambio, 2) }}</strong></p>
                @else
                    <p class="text-sm">Referencia {{ $orden->pago->referencia }}@if ($orden->pago->ultimos_digitos) · tarjeta •••• {{ $orden->pago->ultimos_digitos }}@endif</p>
                @endif
            </div>
            <div class="grid grid-cols-2 gap-2">
                <a href="{{ route('ordenes.ticket', $orden) }}" target="_blank" rel="noopener" class="btn btn-secundario btn-lg"><x-icono nombre="recibo" /> Ticket</a>
                <button type="button" class="btn btn-acento btn-lg" data-nueva-orden>Nueva orden</button>
            </div>
        @elseif ($renglones->isNotEmpty())
            @if (! $cajaAbierta)
                <p class="rounded-xl bg-amber-50 px-3 py-2 text-sm font-medium text-amber-900">
                    Para cobrar hay que abrir la caja. <a href="{{ route('caja.index') }}" class="font-bold underline">Abrir caja</a>
                </p>
            @else
                <form class="flex flex-col gap-3" data-form-cobro data-url="{{ route('pos.orden.cobrar', $orden) }}">
                    <fieldset class="grid grid-cols-2 gap-2">
                        <legend class="etiqueta">Forma de pago</legend>
                        @foreach (\App\Enums\MetodoPago::cases() as $metodo)
                            <label class="flex min-h-12 cursor-pointer items-center justify-center rounded-xl border-2 border-crema-200 font-bold transition has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10">
                                <input type="radio" name="metodo" value="{{ $metodo->value }}" class="sr-only" @checked($loop->first)> {{ $metodo->etiqueta() }}
                            </label>
                        @endforeach
                    </fieldset>
                    <div data-campos-metodo="efectivo" class="flex flex-col gap-2">
                        <label class="etiqueta" for="monto-recibido">Efectivo recibido</label>
                        <input id="monto-recibido" name="monto_recibido" type="number" min="0" step="0.01" inputmode="decimal" class="campo text-xl font-bold" placeholder="0.00">
                        <div class="flex flex-wrap gap-2">
                            <button type="button" class="btn btn-secundario px-3 py-1 text-sm" data-monto-rapido="exacto">Exacto</button>
                            @foreach ([50, 100, 200, 500] as $billete)
                                <button type="button" class="btn btn-secundario px-3 py-1 text-sm" data-monto-rapido="{{ $billete }}">${{ $billete }}</button>
                            @endforeach
                        </div>
                        <p class="text-lg font-bold" data-cambio>Cambio: —</p>
                    </div>
                    <div data-campos-metodo="tarjeta" class="grid grid-cols-[1fr_7rem] gap-2" hidden>
                        <div>
                            <label class="etiqueta" for="referencia">Referencia de la terminal</label>
                            <input id="referencia" name="referencia" maxlength="40" class="campo" placeholder="Autorización" disabled>
                        </div>
                        <div>
                            <label class="etiqueta" for="ultimos">Últimos 4</label>
                            <input id="ultimos" name="ultimos_digitos" maxlength="4" inputmode="numeric" pattern="\d{4}" class="campo" placeholder="1234" disabled>
                        </div>
                        <p class="col-span-2 text-xs text-espresso-500">Cobra en la terminal bancaria y copia aquí la referencia. CaféSync no se conecta con el banco.</p>
                    </div>
                    <button type="submit" class="btn btn-acento btn-lg">Cobrar ${{ number_format((float) $orden->total, 2) }}</button>
                </form>
            @endif
        @endif

        @if ($orden && ! $pagada)
            <button type="button" class="btn btn-secundario" data-cancelar-orden
                    data-confirmar="¿Cancelar la orden {{ $orden->folio }}? Lo que ya se esté preparando se registrará como merma.">Cancelar orden</button>
        @endif
    </div>
</div>

<x-layouts.base :titulo="'Ticket '.$orden->folio" clase-cuerpo="bg-crema-100 print:bg-white">
    @php($moneda = fn ($valor) => '$'.number_format((float) $valor, 2))
    <div class="mx-auto my-6 flex max-w-[80mm] flex-col gap-3 print:my-0" @if (request()->boolean('imprimir')) data-imprimir-auto @endif>
        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn btn-primario flex-1" data-imprimir><x-icono nombre="recibo" /> Imprimir o guardar PDF</button>
        </div>

        <article class="bg-white p-4 font-mono text-[12px] leading-snug text-black shadow print:p-0 print:shadow-none">
            <header class="text-center">
                <p class="text-base font-bold">{{ config('app.name', 'CaféSync') }}</p>
                <p>Ticket de venta</p>
                <p class="mt-1">{{ $orden->folio }}</p>
                <p>{{ $orden->pagada_en->format('d/m/Y H:i') }}</p>
                <p>{{ $orden->canal_origen->etiqueta() }} · Atendió: {{ $orden->usuario->nombre }}</p>
            </header>

            <hr class="my-2 border-dashed border-black">

            <ul class="flex flex-col gap-2">
                @foreach ($orden->detalles->whereNull('id_detalle_padre')->sortBy('id_detalle_orden') as $renglon)
                    <li>
                        <p class="flex justify-between gap-2 font-bold">
                            <span>{{ $renglon->cantidad }} {{ $renglon->nombre_producto_snapshot }}@if ($renglon->nombre_presentacion_snapshot) ({{ $renglon->nombre_presentacion_snapshot }})@endif</span>
                            <span>{{ $moneda($renglon->subtotal) }}</span>
                        </p>
                        @foreach ([$renglon, ...$renglon->componentes] as $parte)
                            @if ($parte !== $renglon)
                                <p class="pl-2">+ {{ $parte->nombre_producto_snapshot }} ({{ $parte->nombre_presentacion_snapshot }})</p>
                            @endif
                            @foreach ($parte->modificadores as $modificador)
                                <p class="pl-3">
                                    {{ $modificador->accion === \App\Enums\AccionModificador::Quitar ? 'Sin '.Str::lower($modificador->nombre_snapshot) : $modificador->nombre_snapshot }}
                                    @if ($modificador->cantidad > 1) ×{{ $modificador->cantidad }}@endif
                                    @if ((float) $modificador->subtotal > 0) {{ $moneda($modificador->subtotal) }}@endif
                                </p>
                            @endforeach
                            @if ($parte->comentario)
                                <p class="pl-3 italic">«{{ $parte->comentario }}»</p>
                            @endif
                        @endforeach
                    </li>
                @endforeach
            </ul>

            <hr class="my-2 border-dashed border-black">

            <p class="flex justify-between text-base font-bold"><span>TOTAL</span><span>{{ $moneda($orden->total) }}</span></p>
            @if ($orden->pago)
                <p class="flex justify-between"><span>Pago</span><span>{{ $orden->pago->metodo->etiqueta() }}</span></p>
                @if ($orden->pago->monto_recibido !== null)
                    <p class="flex justify-between"><span>Recibido</span><span>{{ $moneda($orden->pago->monto_recibido) }}</span></p>
                    <p class="flex justify-between"><span>Cambio</span><span>{{ $moneda($orden->pago->cambio) }}</span></p>
                @else
                    <p class="flex justify-between"><span>Referencia</span><span>{{ $orden->pago->referencia }}</span></p>
                    @if ($orden->pago->ultimos_digitos)
                        <p class="flex justify-between"><span>Tarjeta</span><span>•••• {{ $orden->pago->ultimos_digitos }}</span></p>
                    @endif
                @endif
                @if ($orden->pago->estado === \App\Enums\EstadoPago::Reembolsado)
                    <p class="mt-1 text-center font-bold">REEMBOLSADO</p>
                @endif
            @endif

            <hr class="my-2 border-dashed border-black">
            <p class="text-center">¡Gracias por tu visita!</p>
            <p class="text-center text-[10px]">Comprobante interno. No es un comprobante fiscal (CFDI).</p>
        </article>
    </div>
</x-layouts.base>

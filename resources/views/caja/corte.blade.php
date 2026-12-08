<x-layouts.base :titulo="'Corte de caja #'.$sesion->id_sesion_caja" clase-cuerpo="bg-crema-100 print:bg-white">
    @php($moneda = fn ($valor) => ((float) $valor < 0 ? '-' : '').'$'.number_format(abs((float) $valor), 2))
    <div class="mx-auto my-6 flex max-w-[80mm] flex-col gap-3 print:my-0">
        <div class="flex gap-2 print:hidden">
            <button type="button" class="btn btn-primario flex-1" data-imprimir><x-icono nombre="recibo" /> Imprimir o guardar PDF</button>
            <a href="{{ route('caja.index') }}" class="btn btn-secundario">Volver</a>
        </div>

        <article class="bg-white p-4 font-mono text-[12px] leading-snug text-black shadow print:p-0 print:shadow-none">
            <header class="text-center">
                <p class="text-base font-bold">{{ config('app.name', 'CaféSync') }}</p>
                <p>{{ $sesion->estaAbierta() ? 'Corte parcial de caja' : 'Corte de caja' }} #{{ $sesion->id_sesion_caja }}</p>
            </header>
            <hr class="my-2 border-dashed border-black">
            <p>Apertura: {{ $sesion->abierta_en->format('d/m/Y H:i') }} · {{ $sesion->usuarioApertura->nombre }}</p>
            @if ($sesion->cerrada_en)
                <p>Cierre: {{ $sesion->cerrada_en->format('d/m/Y H:i') }} · {{ $sesion->usuarioCierre?->nombre }}</p>
            @endif
            <hr class="my-2 border-dashed border-black">
            <p class="flex justify-between"><span>Fondo inicial</span><span>{{ $moneda($resumen['inicial']) }}</span></p>
            <p class="flex justify-between"><span>Ventas en efectivo</span><span>{{ $moneda($resumen['ventas_efectivo']) }}</span></p>
            <p class="flex justify-between"><span>Entradas de efectivo</span><span>{{ $moneda($resumen['entradas']) }}</span></p>
            <p class="flex justify-between"><span>Salidas de efectivo</span><span>{{ $moneda(-1 * (float) $resumen['salidas']) }}</span></p>
            <p class="flex justify-between font-bold"><span>Efectivo esperado</span><span>{{ $moneda($sesion->efectivo_esperado ?? $resumen['esperado']) }}</span></p>
            @if ($sesion->cerrada_en)
                <p class="flex justify-between font-bold"><span>Efectivo contado</span><span>{{ $moneda($sesion->efectivo_contado) }}</span></p>
                <p class="flex justify-between font-bold"><span>Diferencia</span><span>{{ $moneda($sesion->diferencia) }}</span></p>
            @endif
            <hr class="my-2 border-dashed border-black">
            <p class="flex justify-between"><span>Ventas con tarjeta</span><span>{{ $moneda($resumen['ventas_tarjeta']) }}</span></p>
            <p class="flex justify-between"><span>Ventas cobradas</span><span>{{ $resumen['ventas'] }}</span></p>
            @if ($sesion->movimientos->isNotEmpty())
                <hr class="my-2 border-dashed border-black">
                <p class="font-bold">Movimientos</p>
                @foreach ($sesion->movimientos as $movimiento)
                    <p class="flex justify-between gap-2"><span>{{ $movimiento->tipo === \App\Enums\TipoMovimientoCaja::Salida ? 'Salida' : 'Entrada' }}: {{ $movimiento->motivo }}</span><span>{{ $moneda($movimiento->monto) }}</span></p>
                @endforeach
            @endif
            @if ($sesion->nota_cierre)
                <hr class="my-2 border-dashed border-black">
                <p class="italic">{{ $sesion->nota_cierre }}</p>
            @endif
            <hr class="my-2 border-dashed border-black">
            <p class="text-center text-[10px]">Registro interno: CaféSync no se conecta con el cajón ni con la terminal bancaria.</p>
        </article>
    </div>
</x-layouts.base>

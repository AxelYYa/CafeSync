{{-- Personalizaciones y comentario de un renglón, tal como se cobraron. --}}
@if ($renglon->modificadores->isNotEmpty() || $renglon->comentario)
    <ul class="mt-1 flex flex-col text-sm text-espresso-700">
        @foreach ($renglon->modificadores as $modificador)
            <li>
                @switch($modificador->accion)
                    @case(\App\Enums\AccionModificador::Quitar) <span class="font-semibold text-red-700">Sin</span> {{ Str::lower($modificador->nombre_snapshot) }} @break
                    @case(\App\Enums\AccionModificador::Sustituir) <span class="font-semibold">{{ $modificador->grupo_snapshot }}:</span> {{ $modificador->nombre_snapshot }} @break
                    @case(\App\Enums\AccionModificador::Agregar) + {{ $modificador->nombre_snapshot }}@if ($modificador->cantidad > 1) × {{ $modificador->cantidad }}@endif @break
                    @default {{ $modificador->nombre_snapshot }}@if ($modificador->cantidad > 1) × {{ $modificador->cantidad }}@endif
                @endswitch
                @if ((float) $modificador->subtotal > 0)
                    <span class="text-espresso-500">(+${{ number_format((float) $modificador->subtotal, 2) }})</span>
                @endif
            </li>
        @endforeach
        @if ($renglon->comentario)
            <li class="mt-1 rounded-lg bg-caramelo-500/10 px-2 py-1 italic">«{{ $renglon->comentario }}»</li>
        @endif
    </ul>
@endif

{{--
    Panel de personalización de un producto. Sin $prefijo es el formulario completo del renglón; con $prefijo
    (componentes[ID]) es solo la parte de un componente de combo, que el POS inserta dentro del formulario principal.
--}}
@use('App\Enums\TipoGrupoModificador')
@php
    $idComponente = $prefijo ? (int) preg_replace('/\D/', '', $prefijo) : null;
    $configuracion = $prefijo ? ($detalle?->configuracion['componentes'][$idComponente] ?? []) : ($detalle?->configuracion ?? []);
    $elegidas = $configuracion['opciones'] ?? [];
    $quitados = $configuracion['quitar_ingredientes'] ?? [];
    $campo = fn (string $nombre) => $prefijo ? "{$prefijo}[{$nombre}]" : $nombre;
    $presentacionActual = $detalle?->id_presentacion ?? $presentaciones->firstWhere('predeterminada', true)?->id_presentacion ?? $presentaciones->first()?->id_presentacion;
    $moneda = fn ($valor) => '$'.number_format((float) $valor, 2);
@endphp

@if (! $prefijo)
<form class="flex max-h-[90dvh] flex-col" data-form-renglon>
    <header class="flex items-start gap-4 border-b border-crema-200 p-5">
        @if ($producto->urlImagen())
            <img src="{{ $producto->urlImagen() }}" alt="" class="size-16 shrink-0 rounded-xl">
        @endif
        <div class="min-w-0 flex-1">
            <h2 class="text-xl font-bold">{{ $producto->nombre }}</h2>
            <p class="text-sm text-espresso-600">{{ $producto->descripcion }}</p>
        </div>
        <button type="button" class="btn btn-fantasma size-11 p-0" data-cerrar-personalizar aria-label="Cerrar"><x-icono nombre="x" /></button>
    </header>

    <div class="flex flex-col gap-5 overflow-y-auto p-5">
        @if ($presentaciones->count() > 1)
            <fieldset>
                <legend class="etiqueta">Presentación</legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($presentaciones as $presentacion)
                        <label class="flex cursor-pointer flex-col rounded-xl border-2 border-crema-200 px-4 py-2 transition has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10 hover:bg-crema-100">
                            <input type="radio" name="id_presentacion" value="{{ $presentacion->id_presentacion }}" class="sr-only" required
                                   data-es-combo="{{ $presentacion->es_combo ? '1' : '0' }}" data-piezas="{{ $presentacion->piezas }}"
                                   @checked($presentacionActual === $presentacion->id_presentacion)>
                            <span class="font-bold">{{ $presentacion->nombre }}@if ($presentacion->capacidadMl()) <span class="font-normal text-espresso-500">{{ $presentacion->capacidadMl() }} ml</span>@endif</span>
                            <span class="text-sm text-caramelo-700">{{ $moneda($presentacion->precio) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @else
            <input type="hidden" name="id_presentacion" value="{{ $presentacionActual }}"
                   data-es-combo="0" data-piezas="{{ $presentaciones->first()?->piezas }}">
        @endif
@else
    <input type="hidden" name="{{ $campo('id_producto') }}" value="{{ $producto->id_producto }}">
@endif

        @if ($removibles->isNotEmpty())
            <fieldset>
                <legend class="etiqueta">Ingredientes <span class="font-normal text-espresso-500">(toca para quitar o restaurar)</span></legend>
                <div class="flex flex-wrap gap-2">
                    @foreach ($removibles as $ingrediente)
                        <label class="group flex cursor-pointer items-center gap-1 rounded-full border border-emerald-300 bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-900 transition has-checked:border-red-300 has-checked:bg-red-50 has-checked:text-red-800">
                            <input type="checkbox" name="{{ $campo('quitar_ingredientes') }}[]" value="{{ $ingrediente['id_ingrediente'] }}" class="sr-only" @checked(in_array($ingrediente['id_ingrediente'], $quitados, true))>
                            <x-icono nombre="check" clase="size-4 group-has-checked:hidden" />
                            <span class="hidden group-has-checked:inline">Sin</span>
                            <span class="group-has-checked:line-through">{{ $ingrediente['nombre'] }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endif

        @foreach ($grupos as ['grupo' => $grupo, 'opciones' => $opciones])
            @php
                $pivote = $grupo->pivot;
                $maximo = $pivote->max_por_opcion ?? $grupo->max_por_opcion;
                $elegidaUnica = $opciones->first(fn ($opcion) => isset($elegidas[$opcion->id_opcion]))?->id_opcion ?? $pivote->id_opcion_predeterminada;
            @endphp
            <fieldset data-grupo="{{ $grupo->clave }}" data-tipo="{{ $grupo->tipo->value }}">
                <legend class="etiqueta">{{ $grupo->nombre }}
                    @if ($grupo->tipo === TipoGrupoModificador::Cantidad)<span class="font-normal text-espresso-500">(hasta {{ $maximo }} por opción)</span>@endif
                    @if ($grupo->tipo === TipoGrupoModificador::Reparto)<span class="font-normal text-espresso-500" data-contador-piezas>(elige las piezas)</span>@endif
                </legend>

                @if ($grupo->tipo === TipoGrupoModificador::Unica || $grupo->tipo === TipoGrupoModificador::Multiple)
                    <div class="flex flex-wrap gap-2">
                        @foreach ($opciones as $opcion)
                            <label class="flex cursor-pointer items-center gap-1 rounded-xl border-2 border-crema-200 px-3 py-2 text-sm font-semibold transition has-checked:border-caramelo-500 has-checked:bg-caramelo-500/10 hover:bg-crema-100">
                                @if ($grupo->tipo === TipoGrupoModificador::Unica)
                                    <input type="radio" name="{{ $campo('unica') }}[{{ $grupo->id_grupo }}]" value="{{ $opcion->id_opcion }}" class="sr-only" @checked($elegidaUnica === $opcion->id_opcion)>
                                @else
                                    <input type="checkbox" name="{{ $campo('opciones') }}[{{ $opcion->id_opcion }}]" value="1" class="sr-only" @checked(isset($elegidas[$opcion->id_opcion]))>
                                @endif
                                {{ $opcion->nombre }}
                                @if ((float) $opcion->precio > 0)<span class="font-normal text-caramelo-700">+{{ $moneda($opcion->precio) }}</span>@endif
                            </label>
                        @endforeach
                    </div>
                @else
                    <div class="grid gap-2 sm:grid-cols-2">
                        @foreach ($opciones as $opcion)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-crema-200 px-3 py-1.5" data-contador>
                                <span class="text-sm font-semibold">{{ $opcion->nombre }}
                                    @if ((float) $opcion->precio > 0)<span class="block font-normal text-caramelo-700">+{{ $moneda($opcion->precio) }} c/u</span>@endif
                                </span>
                                <span class="flex items-center gap-1">
                                    <button type="button" class="btn btn-secundario size-9 p-0" data-paso="-1" aria-label="Menos {{ $opcion->nombre }}"><x-icono nombre="menos" clase="size-4" /></button>
                                    <input type="number" name="{{ $campo('opciones') }}[{{ $opcion->id_opcion }}]" value="{{ $elegidas[$opcion->id_opcion] ?? 0 }}"
                                           min="0" max="{{ $grupo->tipo === TipoGrupoModificador::Reparto ? 20 : $maximo }}" readonly
                                           class="w-10 border-0 bg-transparent text-center text-lg font-bold tabular-nums" aria-label="Cantidad de {{ $opcion->nombre }}">
                                    <button type="button" class="btn btn-secundario size-9 p-0" data-paso="1" aria-label="Más {{ $opcion->nombre }}"><x-icono nombre="mas" clase="size-4" /></button>
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </fieldset>
        @endforeach

        <div>
            <label class="etiqueta" for="{{ $campo('comentario') }}">Comentario de este producto <span class="font-normal text-espresso-500">(opcional)</span></label>
            <input type="text" id="{{ $campo('comentario') }}" name="{{ $campo('comentario') }}" maxlength="255" class="campo" value="{{ $configuracion['comentario'] ?? '' }}"
                   placeholder="Ej. cortar a la mitad, servir el caramelo aparte…">
        </div>

@if (! $prefijo)
        @if ($componentes->isNotEmpty())
            <section class="flex flex-col gap-4 rounded-2xl border border-crema-200 bg-crema-50 p-4" data-seccion-combo hidden>
                <h3 class="font-bold">Incluido en el combo</h3>
                @foreach ($componentes as ['componente' => $componente, 'sustitutos' => $sustitutos])
                    @php
                        $elegidaComponente = $configuracion['componentes'][$componente->id_componente]['id_presentacion'] ?? $componente->id_presentacion_predeterminada;
                        $precioBase = (float) $componente->presentacionPredeterminada->precio;
                    @endphp
                    <div class="flex flex-col gap-3" data-componente="{{ $componente->id_componente }}">
                        <label class="etiqueta" for="componente-{{ $componente->id_componente }}">{{ $componente->nombre }}</label>
                        <select id="componente-{{ $componente->id_componente }}" class="campo" name="componentes[{{ $componente->id_componente }}][id_presentacion]"
                                data-sustituto data-url-base="{{ url('/pos/productos') }}" @if ($detalle) data-detalle="{{ $detalle->id_detalle_orden }}" @endif>
                            @foreach ($sustitutos->isEmpty() ? collect([$componente->presentacionPredeterminada]) : $sustitutos as $sustituto)
                                @php($diferencia = max(0, (float) $sustituto->precio - $precioBase))
                                <option value="{{ $sustituto->id_presentacion }}" data-producto="{{ $sustituto->id_producto }}" @selected($elegidaComponente === $sustituto->id_presentacion)>
                                    {{ $sustituto->producto->nombre }} · {{ $sustituto->nombre }}{{ $diferencia > 0 ? ' (+'.$moneda($diferencia).')' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <div class="flex flex-col gap-4 border-l-4 border-crema-200 pl-3" data-subformulario></div>
                    </div>
                @endforeach
            </section>
        @endif
    </div>

    <footer class="flex flex-col gap-3 border-t border-crema-200 p-5">
        <p class="hidden rounded-xl bg-red-50 px-3 py-2 text-sm font-medium text-red-800" data-error-renglon role="alert"></p>
        <div class="flex items-center gap-3">
            <span class="flex items-center gap-1">
                <button type="button" class="btn btn-secundario size-11 p-0" data-cantidad-paso="-1" aria-label="Una unidad menos"><x-icono nombre="menos" /></button>
                <input type="number" name="cantidad" value="{{ $detalle?->cantidad ?? 1 }}" min="1" max="20" readonly
                       class="w-12 border-0 bg-transparent text-center text-xl font-bold tabular-nums" aria-label="Cantidad">
                <button type="button" class="btn btn-secundario size-11 p-0" data-cantidad-paso="1" aria-label="Una unidad más"><x-icono nombre="mas" /></button>
            </span>
            <span class="ml-auto text-right">
                <span class="block text-xs text-espresso-500">Precio calculado por el servidor</span>
                <span class="text-2xl font-bold tabular-nums" data-precio-renglon>—</span>
            </span>
        </div>
        <div class="grid grid-cols-[auto_1fr] gap-2">
            <button type="button" class="btn btn-secundario btn-lg" data-cerrar-personalizar>Cancelar</button>
            <button type="submit" class="btn btn-acento btn-lg" data-guardar-renglon>{{ $detalle ? 'Guardar cambios' : 'Agregar a la orden' }}</button>
        </div>
    </footer>
</form>
@endif

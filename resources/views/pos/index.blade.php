<x-layouts.app titulo="Punto de venta" descripcion="Toca un producto para personalizarlo y agregarlo. Cada producto llega a preparación en cuanto se agrega." ancho="max-w-[110rem]">
    <x-slot:acciones>
        <a href="{{ route('ordenes.index') }}" class="btn btn-secundario"><x-icono nombre="taza" /> Órdenes en curso</a>
    </x-slot:acciones>

    <p class="hidden" data-aviso-pos role="status" aria-live="polite" hidden></p>

    <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_28rem]" data-pos
         data-url-abrir="{{ route('pos.orden.abrir') }}"
         data-url-calcular="{{ route('pos.calcular') }}"
         data-url-orden="{{ url('/pos/orden') }}">
        <section aria-label="Catálogo" class="flex min-w-0 flex-col gap-4">
            @if ($catalogo->isEmpty())
                <x-vacio icono="receta" titulo="No hay productos a la venta">El gerente debe dar de alta productos activos con estación y receta.</x-vacio>
            @else
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="flex gap-2 overflow-x-auto pb-1" role="tablist" aria-label="Categorías">
                        @foreach ($catalogo as $indice => $grupo)
                            <button type="button" role="tab" class="btn btn-secundario shrink-0 aria-selected:border-caramelo-500 aria-selected:bg-caramelo-500/10"
                                    aria-selected="{{ $indice === 0 ? 'true' : 'false' }}" data-pestana="{{ $grupo['categoria']->slug }}">
                                {{ $grupo['categoria']->nombre }}
                            </button>
                        @endforeach
                    </div>
                    <label class="sm:ml-auto sm:w-64">
                        <span class="sr-only">Buscar producto</span>
                        <input type="search" class="campo" placeholder="Buscar producto…" data-buscar-producto autocomplete="off">
                    </label>
                </div>

                @foreach ($catalogo as $indice => $grupo)
                    <div class="flex flex-col gap-6" role="tabpanel" data-panel-categoria="{{ $grupo['categoria']->slug }}" @if ($indice > 0) hidden @endif>
                        @foreach ($grupo['secciones'] as $seccion => $productos)
                            <div data-seccion>
                                <h2 class="mb-3 text-sm font-bold tracking-wide text-espresso-600 uppercase">{{ $seccion }}</h2>
                                <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4 2xl:grid-cols-5">
                                    @foreach ($productos as $producto)
                                        @php
                                            $fila = $disponibilidad->get($producto->id_producto);
                                            $agotado = $fila !== null && $fila['tiene_receta'] && $fila['maximo'] === 0;
                                            $desde = $producto->presentaciones->where('es_combo', false)->min('precio') ?? $producto->precio;
                                        @endphp
                                        <button type="button"
                                                data-producto="{{ $producto->id_producto }}"
                                                data-nombre="{{ $producto->nombre }}"
                                                data-estacion="{{ $producto->id_estacion }}"
                                                data-url-personalizar="{{ route('pos.personalizar', $producto) }}"
                                                @disabled($agotado)
                                                class="tarjeta flex min-h-36 flex-col gap-2 overflow-hidden p-3 text-left transition hover:border-caramelo-400 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60">
                                            @if ($producto->urlImagen())
                                                <img src="{{ $producto->urlImagen() }}" alt="" class="mx-auto size-16 rounded-xl" loading="lazy">
                                            @endif
                                            <span class="text-sm leading-snug font-bold">{{ $producto->nombre }}</span>
                                            <span class="mt-auto flex w-full items-end justify-between gap-2">
                                                <span class="font-bold text-caramelo-700">
                                                    @if ($producto->presentaciones->where('es_combo', false)->count() > 1)<span class="text-xs font-semibold text-espresso-500">desde</span>@endif
                                                    ${{ number_format((float) $desde, 2) }}
                                                </span>
                                                @if ($agotado)
                                                    <span class="insignia bg-red-100 text-red-800">Agotado</span>
                                                @elseif ($fila !== null && $fila['tiene_receta'] && $fila['maximo'] <= 5)
                                                    <span class="insignia bg-amber-100 text-amber-800">Quedan {{ $fila['maximo'] }}</span>
                                                @endif
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            @endif
        </section>

        <aside aria-label="Orden actual" class="xl:sticky xl:top-6 xl:self-start" data-panel-orden>
            @include('pos._orden', ['orden' => $orden, 'canales' => $canales, 'cajaAbierta' => $cajaAbierta])
        </aside>
    </div>

    <dialog class="m-auto w-[min(46rem,calc(100vw-1.5rem))] rounded-3xl bg-white p-0 text-espresso-900 shadow-2xl" data-dialogo-personalizar aria-label="Personalizar producto">
        <div data-contenido-personalizar></div>
    </dialog>
</x-layouts.app>

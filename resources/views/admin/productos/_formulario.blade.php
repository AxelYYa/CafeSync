{{-- Formulario de alta y edición de productos. $producto es null en el alta. --}}
@use('App\Enums\CompatibilidadLeche')
@use('App\Enums\IlustracionProducto')
@use('App\Enums\TamanoBebida')
@use('App\Enums\TemperaturaProducto')
@use('App\Enums\TipoGrupoModificador')
@use('App\Enums\TipoProducto')
@php
    $presentaciones = collect(old('presentaciones', $producto?->presentaciones->sortBy('orden')->map(fn ($p) => [
        'id_presentacion' => $p->id_presentacion, 'nombre' => $p->nombre, 'tamano' => $p->tamano?->value, 'precio' => $p->precio, 'piezas' => $p->piezas, 'activa' => $p->activa, 'es_combo' => $p->es_combo,
    ])->values()->all() ?? [['nombre' => 'Individual', 'precio' => '', 'activa' => true]]));
    $presentaciones = $presentaciones->concat(array_fill(0, 2, ['nombre' => '', 'precio' => '', 'activa' => true]));
    $asignados = $producto?->gruposModificadores->keyBy('id_grupo') ?? collect();
    $seleccion = fn (string $campo, $valor) => old($campo, $valor);
@endphp

@error('producto')
    <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-red-900">
        <x-icono nombre="alerta" class="mt-0.5 size-5 shrink-0" />
        <p class="text-sm font-medium">{{ $message }}</p>
    </div>
@enderror

<section class="tarjeta grid gap-4 p-6 md:grid-cols-2">
    <div class="md:col-span-2">
        <x-campo nombre="nombre" etiqueta="Nombre" :valor="$producto?->nombre" required minlength="3" maxlength="120" />
    </div>
    <div class="md:col-span-2">
        <label for="descripcion" class="etiqueta">Descripción</label>
        <textarea id="descripcion" name="descripcion" rows="2" maxlength="1000" class="campo">{{ old('descripcion', $producto?->descripcion) }}</textarea>
    </div>
    @foreach ([
        'id_categoria' => ['Categoría', $categorias->mapWithKeys(fn ($c) => [$c->id_categoria => ($c->padre ? $c->padre->nombre.' › ' : '').$c->nombre]), $producto?->id_categoria],
        'id_estacion' => ['Estación de preparación', $estaciones->pluck('nombre', 'id_estacion'), $producto?->id_estacion],
        'tipo' => ['Tipo', collect(TipoProducto::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()]), $producto?->tipo?->value ?? 'preparado'],
        'compatibilidad_leche' => ['Leche', collect(CompatibilidadLeche::cases())->mapWithKeys(fn ($c) => [$c->value => $c->etiqueta()]), $producto?->compatibilidad_leche?->value ?? 'no_aplica'],
        'temperatura' => ['Temperatura', collect(TemperaturaProducto::cases())->mapWithKeys(fn ($t) => [$t->value => $t->etiqueta()]), $producto?->temperatura?->value ?? 'ambiente'],
        'ilustracion' => ['Ilustración (si no hay foto)', collect(IlustracionProducto::cases())->mapWithKeys(fn ($i) => [$i->value => $i->etiqueta()])->prepend('Ninguna', ''), $producto?->ilustracion?->value ?? ''],
    ] as $campo => [$etiqueta, $opciones, $valor])
        <div>
            <label for="{{ $campo }}" class="etiqueta">{{ $etiqueta }}</label>
            <select id="{{ $campo }}" name="{{ $campo }}" class="campo" @if ($campo !== 'ilustracion') required @endif>
                @foreach ($opciones as $clave => $texto)
                    <option value="{{ $clave }}" @selected((string) $seleccion($campo, $valor) === (string) $clave)>{{ $texto }}</option>
                @endforeach
            </select>
            @error($campo)<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        </div>
    @endforeach
    <div class="flex flex-col gap-2 md:col-span-2 sm:flex-row">
        @foreach (['activo' => ['Producto activo', 'Si está inactivo no aparece en el POS.', $producto?->activo ?? true], 'calentable' => ['Se puede calentar', 'Ofrece «calentado / sin calentar» en panadería.', $producto?->calentable ?? false]] as $campo => [$texto, $ayuda, $valor])
            <label class="flex min-h-11 flex-1 cursor-pointer items-center gap-3 rounded-xl border border-crema-300 px-4 py-2">
                <input type="hidden" name="{{ $campo }}" value="0">
                <input type="checkbox" name="{{ $campo }}" value="1" class="size-5 accent-emerald-700" @checked(old($campo, $valor))>
                <span><span class="font-semibold">{{ $texto }}</span> <span class="block text-sm text-espresso-500">{{ $ayuda }}</span></span>
            </label>
        @endforeach
    </div>
    <div class="flex items-center gap-4 md:col-span-2">
        @if ($producto?->urlImagen())
            <img src="{{ $producto->urlImagen() }}" alt="" class="size-20 rounded-xl object-cover">
        @endif
        <div class="flex-1">
            <label for="foto" class="etiqueta">Foto <span class="font-normal text-espresso-500">(JPG, PNG o WebP, máx. 2 MB)</span></label>
            <input id="foto" type="file" name="foto" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="campo">
            @error('foto')<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
            @if ($producto?->imagen_ruta)
                <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="quitar_foto" value="1" class="size-4"> Quitar la foto y usar la ilustración</label>
            @endif
        </div>
    </div>
</section>

<section class="tarjeta overflow-hidden">
    <header class="p-5">
        <h2 class="font-bold">Presentaciones y precios</h2>
        <p class="text-sm text-espresso-600">La primera es la predeterminada. Las filas vacías se ignoran. Los combos se configuran en el catálogo base.</p>
    </header>
    <div class="overflow-x-auto">
        <table class="tabla w-full text-sm">
            <thead><tr><th class="text-left">Nombre</th><th class="text-left">Tamaño</th><th class="text-left">Precio</th><th class="text-left">Piezas</th><th class="text-left">Activa</th></tr></thead>
            <tbody>
                @foreach ($presentaciones as $i => $presentacion)
                    <tr>
                        <td>
                            @if (! empty($presentacion['id_presentacion']))<input type="hidden" name="presentaciones[{{ $i }}][id_presentacion]" value="{{ $presentacion['id_presentacion'] }}">@endif
                            <input name="presentaciones[{{ $i }}][nombre]" value="{{ $presentacion['nombre'] ?? '' }}" maxlength="40" class="campo" placeholder="Ej. Mediano" @readonly(! empty($presentacion['es_combo']))>
                        </td>
                        <td>
                            <select name="presentaciones[{{ $i }}][tamano]" class="campo">
                                <option value="">—</option>
                                @foreach (TamanoBebida::cases() as $tamano)
                                    <option value="{{ $tamano->value }}" @selected(($presentacion['tamano'] ?? '') === $tamano->value)>{{ $tamano->etiqueta() }} ({{ $tamano->capacidadMl() }} ml)</option>
                                @endforeach
                            </select>
                        </td>
                        <td><input name="presentaciones[{{ $i }}][precio]" value="{{ $presentacion['precio'] ?? '' }}" type="number" step="0.01" min="0" class="campo w-28" inputmode="decimal"></td>
                        <td><input name="presentaciones[{{ $i }}][piezas]" value="{{ $presentacion['piezas'] ?? '' }}" type="number" min="1" max="50" class="campo w-20"></td>
                        <td>
                            <input type="hidden" name="presentaciones[{{ $i }}][activa]" value="0">
                            <input type="checkbox" name="presentaciones[{{ $i }}][activa]" value="1" class="size-5" @checked($presentacion['activa'] ?? true)>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @error('presentaciones.*.precio')<p class="px-5 pb-4 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
</section>

<section class="tarjeta p-5">
    <h2 class="font-bold">Personalizaciones que admite</h2>
    <p class="text-sm text-espresso-600">El POS solo muestra los grupos marcados. La opción predeterminada se aplica sola y debe costar $0. Los precios de cada opción se cambian en «Personalizaciones».</p>
    <div class="mt-4 grid gap-2 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($grupos as $grupo)
            @php($pivote = $asignados->get($grupo->id_grupo)?->pivot)
            <div class="flex flex-col gap-2 rounded-xl border border-crema-200 p-3">
                <label class="flex items-center gap-2 font-semibold">
                    <input type="hidden" name="grupos[{{ $grupo->id_grupo }}][incluir]" value="0">
                    <input type="checkbox" name="grupos[{{ $grupo->id_grupo }}][incluir]" value="1" class="size-5" @checked(old("grupos.{$grupo->id_grupo}.incluir", $pivote !== null))>
                    {{ $grupo->nombre }} <span class="text-xs font-normal text-espresso-500">({{ $grupo->opciones->count() }} opciones)</span>
                </label>
                @if ($grupo->tipo === TipoGrupoModificador::Unica)
                    <select name="grupos[{{ $grupo->id_grupo }}][id_opcion_predeterminada]" class="campo py-1 text-sm" aria-label="Opción predeterminada de {{ $grupo->nombre }}">
                        <option value="">Sin predeterminada</option>
                        @foreach ($grupo->opciones->filter(fn ($o) => (float) $o->precio === 0.0) as $opcion)
                            <option value="{{ $opcion->id_opcion }}" @selected((int) old("grupos.{$grupo->id_grupo}.id_opcion_predeterminada", $pivote?->id_opcion_predeterminada) === $opcion->id_opcion)>{{ $opcion->nombre }}</option>
                        @endforeach
                    </select>
                @endif
            </div>
        @endforeach
    </div>
</section>

<div class="flex flex-wrap gap-3">
    <button type="submit" class="btn btn-primario btn-lg">{{ $producto ? 'Guardar cambios' : 'Crear producto' }}</button>
    @if ($producto && $producto->tipo !== TipoProducto::Caja)
        <a href="{{ route('admin.recetas.edit', $producto) }}" class="btn btn-secundario btn-lg"><x-icono nombre="receta" /> Recetas por presentación</a>
    @endif
    <a href="{{ route('admin.productos.index') }}" class="btn btn-fantasma btn-lg">Volver</a>
</div>

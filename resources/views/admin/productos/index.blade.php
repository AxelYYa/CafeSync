<x-layouts.app titulo="Productos y recetas" descripcion="Catálogo del POS: datos, foto, precios por presentación, personalizaciones y receta de cada tamaño. Los productos no se borran; se desactivan." ancho="max-w-[100rem]">
    <x-slot:acciones>
        <a href="{{ route('admin.productos.create') }}" class="btn btn-acento"><x-icono nombre="mas" /> Nuevo producto</a>
    </x-slot:acciones>

    <form method="GET" class="tarjeta flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label for="buscar" class="etiqueta">Buscar</label>
            <input id="buscar" name="buscar" value="{{ $filtros['buscar'] ?? '' }}" class="campo" placeholder="Nombre del producto">
        </div>
        <div>
            <label for="categoria" class="etiqueta">Categoría</label>
            <select id="categoria" name="categoria" class="campo">
                <option value="">Todas</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria->id_categoria }}" @selected((int) ($filtros['categoria'] ?? 0) === $categoria->id_categoria)>{{ $categoria->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="estado" class="etiqueta">Estado</label>
            <select id="estado" name="estado" class="campo">
                <option value="">Todos</option>
                <option value="activos" @selected(($filtros['estado'] ?? '') === 'activos')>Activos</option>
                <option value="inactivos" @selected(($filtros['estado'] ?? '') === 'inactivos')>Inactivos</option>
            </select>
        </div>
        <button class="btn btn-primario">Filtrar</button>
    </form>

    <section class="tarjeta overflow-hidden">
        @if ($productos->isEmpty())
            <x-vacio icono="receta" titulo="Sin productos">No hay productos con ese filtro.</x-vacio>
        @else
            <div class="overflow-x-auto">
                <table class="tabla w-full text-sm">
                    <thead><tr><th class="text-left">Producto</th><th class="text-left">Categoría</th><th class="text-left">Estación</th><th class="text-left">Presentaciones</th><th class="text-left">Estado</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($productos as $producto)
                            <tr @class(['opacity-60' => ! $producto->activo])>
                                <td>
                                    <span class="flex items-center gap-3">
                                        @if ($producto->urlImagen())<img src="{{ $producto->urlImagen() }}" alt="" class="size-10 rounded-lg object-cover">@endif
                                        <span class="font-semibold">{{ $producto->nombre }}</span>
                                    </span>
                                </td>
                                <td>{{ $producto->categoria?->nombre ?? '—' }}</td>
                                <td>{{ $producto->estacion->nombre }}</td>
                                <td>{{ $producto->presentaciones->map(fn ($p) => $p->nombre.' $'.number_format((float) $p->precio, 2))->join(' · ') ?: '—' }}</td>
                                <td><span @class(['insignia', 'bg-emerald-100 text-emerald-800' => $producto->activo, 'bg-stone-200 text-stone-700' => ! $producto->activo])>{{ $producto->activo ? 'Activo' : 'Inactivo' }}</span></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('admin.productos.edit', $producto) }}" class="btn btn-secundario px-3 py-1">Editar</a>
                                    @if ($producto->tipo !== \App\Enums\TipoProducto::Caja)
                                        <a href="{{ route('admin.recetas.edit', $producto) }}" class="btn btn-fantasma px-3 py-1">Receta</a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4">{{ $productos->links() }}</div>
        @endif
    </section>
</x-layouts.app>

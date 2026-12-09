<x-layouts.app titulo="Ingredientes" descripcion="Insumos del inventario con sus existencias y el mínimo que dispara la alerta de reabasto. Las existencias cambian con movimientos, nunca a mano.">
    <x-slot:acciones>
        <a href="{{ route('admin.inventario.index') }}" class="btn btn-secundario"><x-icono nombre="inventario" /> Movimientos</a>
        <a href="{{ route('admin.ingredientes.create') }}" class="btn btn-acento"><x-icono nombre="mas" /> Nuevo insumo</a>
    </x-slot:acciones>

    <form method="GET" action="{{ route('admin.ingredientes.index') }}" class="tarjeta flex flex-wrap items-end gap-3 p-4">
        <x-campo nombre="buscar" etiqueta="Buscar" :valor="$filtros['buscar'] ?? null" placeholder="Nombre del insumo" />
        <label class="flex min-h-11 items-center gap-2 text-sm font-semibold">
            <input type="checkbox" name="alerta" value="1" class="size-5" @checked($filtros['alerta'] ?? false)> Solo bajo el mínimo ({{ $enAlerta }})
        </label>
        <button type="submit" class="btn btn-primario">Filtrar</button>
    </form>

    @if ($ingredientes->isEmpty())
        <x-vacio icono="inventario" titulo="Sin insumos">No hay insumos con ese filtro.</x-vacio>
    @else
        <div class="tarjeta overflow-x-auto">
            <table class="tabla">
                <thead><tr><th>Insumo</th><th class="text-right">Existencia</th><th class="text-right">Mínimo</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                    @foreach ($ingredientes as $ingrediente)
                        <tr @class(['opacity-60' => ! $ingrediente->activo])>
                            <td class="font-semibold">{{ $ingrediente->nombre }}</td>
                            <td class="text-right tabular-nums">{{ rtrim(rtrim((string) $ingrediente->stock_actual, '0'), '.') ?: '0' }} {{ $ingrediente->unidad_medida }}</td>
                            <td class="text-right tabular-nums">{{ rtrim(rtrim((string) $ingrediente->stock_minimo, '0'), '.') ?: '0' }} {{ $ingrediente->unidad_medida }}</td>
                            <td>
                                @if (! $ingrediente->activo)
                                    <span class="insignia bg-stone-200 text-stone-700">Inactivo</span>
                                @elseif ($ingrediente->estaBajoMinimo())
                                    <span class="insignia bg-amber-100 text-amber-800">Reabastecer</span>
                                @else
                                    <span class="insignia bg-emerald-100 text-emerald-800">Suficiente</span>
                                @endif
                            </td>
                            <td class="text-right"><a href="{{ route('admin.ingredientes.edit', $ingrediente) }}" class="btn btn-fantasma">Editar</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        {{ $ingredientes->links() }}
    @endif
</x-layouts.app>

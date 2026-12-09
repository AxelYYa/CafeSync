<x-layouts.app titulo="Nuevo insumo" descripcion="Agrega un insumo al inventario. Después podrás usarlo en las recetas." ancho="max-w-3xl">
    <form method="POST" action="{{ route('admin.ingredientes.store') }}" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        @include('admin.ingredientes._formulario', ['ingrediente' => null])
    </form>
</x-layouts.app>

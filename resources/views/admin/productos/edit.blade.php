<x-layouts.app :titulo="'Editar '.$producto->nombre" descripcion="Los cambios de precio aplican a las órdenes nuevas; las ya cobradas conservan su precio." ancho="max-w-5xl">
    <form method="POST" action="{{ route('admin.productos.update', $producto) }}" enctype="multipart/form-data" class="flex flex-col gap-6" data-enviar-una-vez
          @if ($producto->activo) data-confirmar-si-desactiva="¿Desactivar {{ $producto->nombre }}? Dejará de aparecer en el POS." @endif>
        @csrf
        @method('PUT')
        @include('admin.productos._formulario', ['producto' => $producto])
    </form>
</x-layouts.app>

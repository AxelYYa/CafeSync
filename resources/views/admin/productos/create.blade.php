<x-layouts.app titulo="Nuevo producto" descripcion="Después de crearlo, captura la receta de cada presentación para poder venderlo." ancho="max-w-5xl">
    <form method="POST" action="{{ route('admin.productos.store') }}" enctype="multipart/form-data" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        @include('admin.productos._formulario', ['producto' => null])
    </form>
</x-layouts.app>

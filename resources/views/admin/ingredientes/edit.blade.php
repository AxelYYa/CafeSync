<x-layouts.app :titulo="'Editar '.$ingrediente->nombre" descripcion="Para cambiar existencias registra una entrada, salida o ajuste en «Movimientos»." ancho="max-w-3xl">
    <form method="POST" action="{{ route('admin.ingredientes.update', $ingrediente) }}" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        @method('PUT')
        @include('admin.ingredientes._formulario', ['ingrediente' => $ingrediente])
    </form>
</x-layouts.app>

<x-layouts.app :titulo="'Editar «'.$plantilla->titulo.'»'" descripcion="Los cambios aplican a las asignaciones nuevas y a las pendientes." ancho="max-w-3xl">
    <form method="POST" action="{{ route('admin.plantillas.update', $plantilla) }}" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        @method('PUT')
        @include('admin.plantillas._formulario', ['plantilla' => $plantilla])
    </form>
</x-layouts.app>

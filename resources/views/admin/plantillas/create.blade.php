<x-layouts.app titulo="Nueva plantilla de tarea" descripcion="Describe una tarea operativa para asignarla después." ancho="max-w-3xl">
    <form method="POST" action="{{ route('admin.plantillas.store') }}" class="flex flex-col gap-6" data-enviar-una-vez>
        @csrf
        @include('admin.plantillas._formulario', ['plantilla' => null])
    </form>
</x-layouts.app>

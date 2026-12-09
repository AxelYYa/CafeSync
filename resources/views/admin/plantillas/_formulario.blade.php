{{-- Campos compartidos por alta y edición de plantillas de tareas. $plantilla es null en el alta. --}}
<section class="tarjeta flex flex-col gap-4 p-6">
    <x-campo nombre="titulo" etiqueta="Tarea" :valor="$plantilla?->titulo" required minlength="3" maxlength="120" placeholder="Limpiar máquina de espresso" />
    <div>
        <label for="descripcion" class="etiqueta">Instrucciones <span class="font-normal text-espresso-500">(opcional)</span></label>
        <textarea id="descripcion" name="descripcion" rows="3" maxlength="500" class="campo">{{ old('descripcion', $plantilla?->descripcion) }}</textarea>
        @error('descripcion')<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
    </div>
    <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-crema-300 px-4">
        <input type="hidden" name="activa" value="0">
        <input type="checkbox" name="activa" value="1" class="size-5 accent-emerald-700" @checked(old('activa', $plantilla?->activa ?? true))>
        <span class="font-semibold">Plantilla activa</span>
        <span class="text-sm text-espresso-500">Una plantilla inactiva no puede asignarse; lo ya asignado se conserva.</span>
    </label>
</section>

<div class="flex flex-wrap gap-3">
    <button type="submit" class="btn btn-primario btn-lg">{{ $plantilla ? 'Guardar cambios' : 'Crear plantilla' }}</button>
    <a href="{{ route('admin.plantillas.index') }}" class="btn btn-secundario btn-lg">Cancelar</a>
</div>

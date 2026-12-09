{{-- Campos compartidos por alta y edición de insumos. $ingrediente es null en el alta. --}}
<section class="tarjeta flex flex-col gap-4 p-6">
    <x-campo nombre="nombre" etiqueta="Nombre" :valor="$ingrediente?->nombre" required minlength="2" maxlength="100" placeholder="Leche entera" />

    @if ($ingrediente)
        <p class="text-sm text-espresso-600">Unidad base: <strong>{{ $ingrediente->unidad()->etiqueta() }}</strong>. No se cambia porque las recetas ({{ $ingrediente->detalles_receta_count }}) y el historial usan esa unidad.</p>
    @else
        <div>
            <label for="unidad_medida" class="etiqueta">Unidad base</label>
            <select id="unidad_medida" name="unidad_medida" class="campo" required>
                @foreach ($unidades as $unidad)
                    <option value="{{ $unidad->value }}" @selected(old('unidad_medida') === $unidad->value)>{{ $unidad->etiqueta() }}</option>
                @endforeach
            </select>
            @error('unidad_medida')<p class="mt-1 text-sm font-medium text-red-700">{{ $message }}</p>@enderror
        </div>
        <x-campo nombre="existencia_inicial" etiqueta="Existencia inicial (opcional)" tipo="number" step="0.001" min="0" inputmode="decimal"
                 ayuda="Se registra como una entrada en el historial de movimientos." />
    @endif

    <x-campo nombre="stock_minimo" etiqueta="Mínimo para la alerta de reabasto" tipo="number" step="0.001" min="0" inputmode="decimal" required
             :valor="$ingrediente ? (string) $ingrediente->stock_minimo : null" ayuda="Con 0 el insumo nunca genera alerta." />

    @if ($ingrediente)
        <label class="flex min-h-11 cursor-pointer items-center gap-3 rounded-xl border border-crema-300 px-4">
            <input type="hidden" name="activo" value="0">
            <input type="checkbox" name="activo" value="1" class="size-5 accent-emerald-700" @checked(old('activo', $ingrediente->activo))>
            <span class="font-semibold">Insumo activo</span>
            <span class="text-sm text-espresso-500">Un insumo inactivo no genera alertas ni aparece para registrar movimientos.</span>
        </label>
    @endif
</section>

<div class="flex flex-wrap gap-3">
    <button type="submit" class="btn btn-primario btn-lg">{{ $ingrediente ? 'Guardar cambios' : 'Crear insumo' }}</button>
    <a href="{{ route('admin.ingredientes.index') }}" class="btn btn-secundario btn-lg">Cancelar</a>
</div>

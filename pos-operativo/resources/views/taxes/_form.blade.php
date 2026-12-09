@csrf

<div class="form-grid">
    <div>
        <label class="field-label">Nombre</label>
        <input name="name" value="{{ old('name', $tax->name ?? '') }}" class="input input-bordered w-full" placeholder="Ej. IVA 19%" required>
        @error('name')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
    </div>
    <div>
        <label class="field-label">Tasa (%)</label>
        <input name="rate" type="number" min="0" max="100" step="0.01" value="{{ old('rate', $tax->rate ?? '') }}" class="input input-bordered w-full" required>
        @error('rate')<p class="mt-1 text-xs text-error">{{ $message }}</p>@enderror
    </div>
    <div class="sm:col-span-2">
        <label class="inline-flex items-center gap-2 text-sm">
            <input type="checkbox" name="is_active" value="1" class="checkbox checkbox-primary" @checked(old('is_active', $tax->is_active ?? true))>
            Disponible para nuevos productos y ventas
        </label>
    </div>
</div>

<div class="mt-6 flex gap-2">
    <button class="btn btn-primary">Guardar</button>
    <a href="{{ route('taxes.index') }}" class="btn btn-outline">Cancelar</a>
</div>

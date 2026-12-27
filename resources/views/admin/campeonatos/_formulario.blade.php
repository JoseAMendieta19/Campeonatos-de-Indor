@csrf

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del campeonato</label>
    <input id="nombre" name="nombre" type="text" maxlength="100" required
           value="{{ old('nombre', $campeonato->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

@if ($campeonato->exists)
    <div>
        <label class="block text-sm font-medium">Enlace público (no cambia)</label>
        <p class="mt-1 rounded-lg bg-gray-100 p-3 text-gray-700">/c/{{ $campeonato->slug }}</p>
    </div>
@endif

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="precio_amarilla" class="block text-sm font-medium">Tarjeta amarilla ($)</label>
        <input id="precio_amarilla" name="precio_amarilla" type="number" step="0.01" min="0" required
               value="{{ old('precio_amarilla', $campeonato->precio_amarilla) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('precio_amarilla') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="precio_roja" class="block text-sm font-medium">Tarjeta roja ($)</label>
        <input id="precio_roja" name="precio_roja" type="number" step="0.01" min="0" required
               value="{{ old('precio_roja', $campeonato->precio_roja) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('precio_roja') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex gap-3">
    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar</button>
    <a href="{{ route('admin.campeonatos.index') }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>
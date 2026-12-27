@csrf

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del equipo</label>
    <input id="nombre" name="nombre" type="text" maxlength="80" required
           value="{{ old('nombre', $equipo->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-3 gap-3">
    <div class="col-span-2">
        <label for="dt_nombre" class="block text-sm font-medium">Nombre del DT</label>
        <input id="dt_nombre" name="dt_nombre" type="text" maxlength="100" required
               value="{{ old('dt_nombre', $equipo->dt_nombre) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('dt_nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="dt_edad" class="block text-sm font-medium">Edad</label>
        <input id="dt_edad" name="dt_edad" type="number" min="15" max="99" required
               value="{{ old('dt_edad', $equipo->dt_edad) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('dt_edad') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>

<div>
    <label for="valor_inscripcion" class="block text-sm font-medium">Valor de la inscripción ($)</label>
    <input id="valor_inscripcion" name="valor_inscripcion" type="number" step="0.01" min="0" required
           value="{{ old('valor_inscripcion', $equipo->valor_inscripcion) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('valor_inscripcion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<label class="flex items-center gap-3 text-sm font-medium">
    <input type="checkbox" name="inscripcion_pagada" value="1" class="h-5 w-5"
           @checked(old('inscripcion_pagada', $equipo->inscripcion_pagada))>
    La inscripción ya está pagada
</label>

<div class="flex gap-3">
    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar</button>
    <a href="{{ route('admin.equipos.index', $campeonato) }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>
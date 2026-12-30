@csrf

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del equipo</label>
    <input id="nombre" name="nombre" type="text" maxlength="80" required
           value="{{ old('nombre', $equipo->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="escudo" class="block text-sm font-medium">Escudo del equipo</label>
    @if ($equipo->url_escudo)
        <div class="mt-1 flex items-center gap-3">
            <img src="{{ $equipo->url_escudo }}" alt="Escudo actual de {{ $equipo->nombre }}" class="h-16 w-16 rounded-full bg-gray-100 object-cover">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="quitar_escudo" value="1" class="h-5 w-5">
                Quitar el escudo
            </label>
        </div>
        <p class="mt-1 text-xs text-gray-600">Para cambiarlo, elige otra imagen.</p>
    @endif
    <input id="escudo" name="escudo" type="file" accept="image/jpeg,image/png,image/webp"
           class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm">
    <p class="mt-1 text-xs text-gray-600">JPG, PNG o WEBP, máximo 2 MB. Si el equipo no tiene escudo, déjalo vacío.</p>
    @error('escudo') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_nombre" class="block text-sm font-medium">Nombre del DT</label>
    <input id="dt_nombre" name="dt_nombre" type="text" maxlength="100" required
           value="{{ old('dt_nombre', $equipo->dt_nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('dt_nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_fecha_nacimiento" class="block text-sm font-medium">Fecha de nacimiento del DT</label>
    <input id="dt_fecha_nacimiento" name="dt_fecha_nacimiento" type="date" required
           max="{{ now()->subYears(15)->format('Y-m-d') }}"
           value="{{ old('dt_fecha_nacimiento', $equipo->dt_fecha_nacimiento?->format('Y-m-d')) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @if ($equipo->dt_fecha_nacimiento)
        <p class="mt-1 text-xs text-gray-600">Edad actual: {{ $equipo->dt_edad }} años</p>
    @endif
    @error('dt_fecha_nacimiento') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="dt_foto" class="block text-sm font-medium">Foto del DT</label>
    @if ($equipo->url_dt_foto)
        <div class="mt-1 flex items-center gap-3">
            <img src="{{ $equipo->url_dt_foto }}" alt="Foto actual del DT {{ $equipo->dt_nombre }}" class="h-16 w-16 rounded-full bg-gray-100 object-cover">
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="quitar_dt_foto" value="1" class="h-5 w-5">
                Quitar la foto
            </label>
        </div>
        <p class="mt-1 text-xs text-gray-600">Para cambiarla, elige otra imagen.</p>
    @endif
    <input id="dt_foto" name="dt_foto" type="file" accept="image/jpeg,image/png,image/webp"
           class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm">
    <p class="mt-1 text-xs text-gray-600">JPG, PNG o WEBP, máximo 2 MB.</p>
    @error('dt_foto') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <p class="block text-sm font-medium">Valor de la inscripción</p>
    <p class="mt-1 rounded-lg bg-gray-100 p-3 text-gray-700">
        ${{ number_format($campeonato->valor_inscripcion, 2) }}
        <span class="block text-xs">Igual para todos los equipos. Se cambia en la edición del campeonato.</span>
    </p>
</div>

<div>
    <label for="desempate" class="block text-sm font-medium">Orden de desempate (opcional)</label>
    <input id="desempate" name="desempate" type="number" min="1" max="99" inputmode="numeric"
           value="{{ old('desempate', $equipo->desempate) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    <p class="mt-1 text-xs text-gray-600">Solo se usa si dos equipos quedan empatados en puntos, diferencia y goles a favor. Sale primero el número más bajo.</p>
    @error('desempate') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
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
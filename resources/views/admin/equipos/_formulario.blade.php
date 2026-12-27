@csrf

<div>
    <label for="nombre" class="block text-sm font-medium">Nombre del equipo</label>
    <input id="nombre" name="nombre" type="text" maxlength="80" required
           value="{{ old('nombre', $equipo->nombre) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('nombre') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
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
    <label for="valor_inscripcion" class="block text-sm font-medium">Valor de la inscripción ($)</label>
    <input id="valor_inscripcion" name="valor_inscripcion" type="number" step="0.01" min="0" required
           value="{{ old('valor_inscripcion', $equipo->valor_inscripcion) }}"
           class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    @error('valor_inscripcion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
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
@csrf

<p class="text-sm text-gray-700">Equipos libres en esta fecha: {{ $libres ?: 'ninguno' }}</p>

<div>
    <label for="local_id" class="block text-sm font-medium">Primer equipo</label>
    <select id="local_id" name="local_id" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3">
        <option value="">Elige...</option>
        @foreach ($equipos as $equipo)
            <option value="{{ $equipo->id }}" @selected((int) old('local_id', $partido->local_id) === $equipo->id)>{{ $equipo->nombre }}</option>
        @endforeach
    </select>
    @error('local_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div>
    <label for="visitante_id" class="block text-sm font-medium">Segundo equipo</label>
    <select id="visitante_id" name="visitante_id" required class="mt-1 w-full rounded-lg border border-gray-300 bg-white p-3">
        <option value="">Elige...</option>
        @foreach ($equipos as $equipo)
            <option value="{{ $equipo->id }}" @selected((int) old('visitante_id', $partido->visitante_id) === $equipo->id)>{{ $equipo->nombre }}</option>
        @endforeach
    </select>
    @error('visitante_id') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="dia" class="block text-sm font-medium">Día (opcional)</label>
        <input id="dia" name="dia" type="date"
               value="{{ old('dia', $partido->dia?->format('Y-m-d')) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('dia') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="hora" class="block text-sm font-medium">Hora (opcional)</label>
        <input id="hora" name="hora" type="time"
               value="{{ old('hora', $partido->hora ? substr($partido->hora, 0, 5) : '') }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('hora') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex gap-3">
    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar</button>
    <a href="{{ route('admin.fechas.show', $fecha) }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>
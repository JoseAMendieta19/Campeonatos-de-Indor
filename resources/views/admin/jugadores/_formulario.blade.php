@csrf

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="nombres" class="block text-sm font-medium">Nombres</label>
        <input id="nombres" name="nombres" type="text" maxlength="80" required
               value="{{ old('nombres', $jugador->nombres) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('nombres') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="apellidos" class="block text-sm font-medium">Apellidos</label>
        <input id="apellidos" name="apellidos" type="text" maxlength="80" required
               value="{{ old('apellidos', $jugador->apellidos) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('apellidos') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>

<div class="grid grid-cols-2 gap-3">
    <div>
        <label for="fecha_nacimiento" class="block text-sm font-medium">Fecha de nacimiento</label>
        <input id="fecha_nacimiento" name="fecha_nacimiento" type="date" required
               max="{{ now()->subYears(14)->format('Y-m-d') }}"
               value="{{ old('fecha_nacimiento', $jugador->fecha_nacimiento?->format('Y-m-d')) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @if ($jugador->fecha_nacimiento)
            <p class="mt-1 text-xs text-gray-600">Edad actual: {{ $jugador->edad }} años</p>
        @endif
        @error('fecha_nacimiento') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="categoria" class="block text-sm font-medium">Categoría</label>
        <select id="categoria" name="categoria" required class="mt-1 w-full rounded-lg border border-gray-300 p-3 bg-white">
            <option value="">Elige...</option>
            @foreach (\App\Models\Jugador::CATEGORIAS as $clave => $nombre)
                <option value="{{ $clave }}" @selected(old('categoria', $jugador->categoria) === $clave)>{{ $nombre }}</option>
            @endforeach
        </select>
        @error('categoria') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div class="grid grid-cols-2 gap-3">
    <div>
        <label for="posicion" class="block text-sm font-medium">Posición</label>
        <select id="posicion" name="posicion" required class="mt-1 w-full rounded-lg border border-gray-300 p-3 bg-white">
            <option value="">Elige...</option>
            @foreach (\App\Models\Jugador::POSICIONES as $clave => $nombre)
                <option value="{{ $clave }}" @selected(old('posicion', $jugador->posicion) === $clave)>{{ $clave }} · {{ $nombre }}</option>
            @endforeach
        </select>
        @error('posicion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="numero_camiseta" class="block text-sm font-medium">N.º de camiseta</label>
        <input id="numero_camiseta" name="numero_camiseta" type="number" min="0" max="99" step="1" inputmode="numeric" required
               value="{{ old('numero_camiseta', $jugador->numero_camiseta) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('numero_camiseta') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>
</div>
</div>

<div>
    <label for="foto" class="block text-sm font-medium">Foto (JPG, PNG o WEBP, máximo 4 MB)</label>
    @if ($jugador->foto)
        <img src="{{ $jugador->url_foto }}" alt="Foto actual" class="mt-2 h-24 w-24 rounded-full object-cover">
        <p class="text-xs text-gray-600 mt-1">Si subes otra foto, reemplaza a esta.</p>
    @endif
    <input id="foto" name="foto" type="file" accept="image/*"
           class="mt-2 w-full rounded-lg border border-gray-300 bg-white p-3">
    @error('foto') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
</div>

<div class="flex gap-3">
    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar</button>
    <a href="{{ route('admin.jugadores.index', $equipo) }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
</div>
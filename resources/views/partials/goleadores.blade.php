@forelse ($goleadores as $fila)
    <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center gap-3">
        <span class="w-6 text-center text-lg font-bold">{{ $loop->iteration }}</span>
        @if ($fila['jugador']->url_foto)
            <img src="{{ $fila['jugador']->url_foto }}" alt="Foto de {{ $fila['jugador']->nombre_completo }}" class="h-12 w-12 shrink-0 rounded-full object-cover bg-gray-100">
        @else
            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-bold text-gray-700">{{ $fila['jugador']->iniciales }}</span>
        @endif
        <div class="flex-1 min-w-0">
            <h2 class="font-bold truncate">{{ $fila['jugador']->nombre_completo }}</h2>
            <p class="text-sm text-gray-600 truncate">{{ $fila['jugador']->equipo->nombre }}</p>
        </div>
        <span class="text-2xl font-bold">{{ $fila['goles'] }}</span>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Todavía no hay goles registrados.
    </div>
@endforelse
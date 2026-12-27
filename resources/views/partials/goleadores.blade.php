@forelse ($goleadores as $fila)
    <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center gap-3">
        <span class="w-8 text-center text-lg font-bold">{{ $fila['pos'] }}</span>
        <div class="flex-1 min-w-0">
            <h2 class="font-bold">{{ $fila['jugador']->nombre_completo }}</h2>
            <p class="text-sm text-gray-600">{{ $fila['jugador']->equipo->nombre }}</p>
        </div>
        <span class="text-2xl font-bold">{{ $fila['goles'] }}</span>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Todavía no hay goles registrados.
    </div>
@endforelse
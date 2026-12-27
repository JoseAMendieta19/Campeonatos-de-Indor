<div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
    <p class="font-bold">Llave {{ $llave->posicion }}: {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</p>

    @foreach ($llave->partidos->sortBy(fn ($p) => $p->fecha->numero) as $partido)
        <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-2">
            <p class="text-sm text-gray-700">
                {{ $partido->fecha->etiqueta }}:
                {{ $partido->local->nombre }}
                @if ($partido->yaSeJugo())
                    <strong>{{ $partido->goles_local }} - {{ $partido->goles_visitante }}</strong>
                @else
                    vs
                @endif
                {{ $partido->visitante->nombre }}
                @if ($partido->dia && $partido->hora)
                    · {{ $partido->dia->locale('es')->isoFormat('ddd D MMM') }} {{ substr($partido->hora, 0, 5) }}
                @else
                    · sin programar
                @endif
            </p>
            <a href="{{ route('admin.resultados.edit', $partido) }}" class="shrink-0 rounded-lg border border-green-800 text-green-800 px-3 py-2 text-sm font-semibold">Resultado</a>
        </div>
    @endforeach

    @if ($r['completo'])
        @if ($llave->fase->ida_vuelta)
            <p class="text-sm">Global: {{ $llave->equipoA->nombre }} <strong>{{ $r['a'] }}</strong> - <strong>{{ $r['b'] }}</strong> {{ $llave->equipoB->nombre }}</p>
        @endif

        @if ($llave->ganador)
            <p class="font-bold text-green-900">
                Pasa: {{ $llave->ganador->nombre }}
                @if ($llave->penales_a !== null)
                    (penales {{ $llave->penales_a }} - {{ $llave->penales_b }})
                @endif
            </p>
        @endif

        @if ($r['empatado'])
            <form method="POST" action="{{ route('admin.llaves.penales', $llave) }}" class="space-y-2 rounded-lg border border-orange-700 bg-orange-50 p-3">
                @csrf
                @method('PUT')
                <p class="text-sm font-bold text-orange-900">{{ $llave->fase->ida_vuelta ? 'Global empatado' : 'Partido empatado' }}: registra los penales</p>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex items-center gap-2 text-sm">
                        {{ $llave->equipoA->nombre }}
                        <input name="penales_a" type="number" min="0" max="30" inputmode="numeric" required
                               value="{{ old('penales_a', $llave->penales_a) }}" class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        {{ $llave->equipoB->nombre }}
                        <input name="penales_b" type="number" min="0" max="30" inputmode="numeric" required
                               value="{{ old('penales_b', $llave->penales_b) }}" class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                    </label>
                </div>
                <button type="submit" class="rounded-lg bg-orange-700 text-white px-4 py-3 font-semibold">Guardar penales</button>
            </form>
        @endif
    @else
        <p class="text-sm text-gray-600">{{ $llave->fase->ida_vuelta ? 'El global se calcula cuando se jueguen ida y vuelta.' : 'Se define cuando se juegue el partido.' }}</p>
    @endif
</div>
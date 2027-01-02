@php
    $esIdaVuelta = (bool) $llave->fase->ida_vuelta;
    $partidosLlave = $llave->partidos->sortBy(fn ($p) => $p->fecha->numero)->values();
    $jugados = $partidosLlave->filter(fn ($p) => $p->yaSeJugo());

    $golesA = 0;
    $golesB = 0;
    foreach ($jugados as $p) {
        if ($p->local_id === $llave->equipo_a_id) {
            $golesA += (int) $p->goles_local;
            $golesB += (int) $p->goles_visitante;
        } else {
            $golesA += (int) $p->goles_visitante;
            $golesB += (int) $p->goles_local;
        }
    }

    $faltanPenales = $r['empatado'] && ! $llave->ganador_id;

    $borde = match (true) {
        $faltanPenales => 'border-orange-700',
        (bool) $llave->ganador_id => 'border-green-700',
        default => 'border-gray-200',
    };
@endphp

<details class="group rounded-xl border bg-white {{ $borde }}" @if ($faltanPenales) open @endif>
    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 p-4 [&::-webkit-details-marker]:hidden">
                <div class="min-w-0">
            <p class="font-bold">
                Llave {{ $llave->posicion }} ·
                @if ($r['completo'] || $jugados->isNotEmpty())
                    {{ $llave->equipoA->nombre }} {{ $golesA }} - {{ $golesB }} {{ $llave->equipoB->nombre }}
                @else
                    {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}
                @endif
            </p>

            @if ($llave->ganador)
                <p class="text-sm font-bold text-green-900">
                    Pasa: {{ $llave->ganador->nombre }}
                    @if ($llave->penales_a !== null)
                        (penales {{ $llave->penales_a }} - {{ $llave->penales_b }})
                    @endif
                </p>
            @elseif ($faltanPenales)
                <p class="text-sm font-bold text-orange-800">Empatado: faltan los penales</p>
            @elseif ($jugados->isNotEmpty() && ! $r['completo'])
                <p class="text-sm text-gray-700">Falta la vuelta</p>
            @else
                <p class="text-sm text-gray-700">Sin jugar</p>
            @endif
        </div>

        <svg class="h-5 w-5 shrink-0 text-gray-600 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.17l3.71-3.94a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
        </svg>
    </summary>

    <div class="space-y-3 border-t border-gray-200 p-4">
        @foreach ($partidosLlave as $partido)
            <div class="flex items-center justify-between gap-3">
                <p class="text-sm text-gray-700">
                    {{ $partido->fecha->etiqueta }}:
                    {{ $partido->local->nombre }} (local)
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
                <a href="{{ route('admin.resultados.edit', $partido) }}" class="shrink-0 rounded-lg border border-green-800 px-3 py-2 text-sm font-semibold text-green-800">Resultado</a>
            </div>
        @endforeach

        @if ($faltanPenales)
            <form method="POST" action="{{ route('admin.llaves.penales', $llave) }}" class="space-y-2 rounded-lg border border-orange-700 bg-orange-50 p-3">
                @csrf
                @method('PUT')
                <p class="text-sm font-bold text-orange-900">{{ $esIdaVuelta ? 'Global empatado' : 'Partido empatado' }}: registra los penales</p>
                <div class="flex flex-wrap items-center gap-4">
                    <label class="flex items-center gap-2 text-sm">
                        {{ $llave->equipoA->nombre }}
                        <input name="penales_a" type="number" min="0" max="30" inputmode="numeric" required
                               value="{{ old('penales_a') }}" class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                    </label>
                    <label class="flex items-center gap-2 text-sm">
                        {{ $llave->equipoB->nombre }}
                        <input name="penales_b" type="number" min="0" max="30" inputmode="numeric" required
                               value="{{ old('penales_b') }}" class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                    </label>
                </div>
                <button type="submit" class="rounded-lg bg-orange-700 px-4 py-3 font-semibold text-white">Guardar penales</button>
            </form>
        @endif
    </div>
</details>
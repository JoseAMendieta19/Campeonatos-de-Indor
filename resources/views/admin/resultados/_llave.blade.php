@php
    $esIdaVuelta = $llave->fase->ida_vuelta;
    $partidosLlave = $llave->partidos->sortBy(fn ($p) => $p->fecha->numero)->values();
@endphp

<section class="space-y-3 rounded-xl border border-blue-300 bg-blue-50 p-4" aria-label="Estado de la llave">
    <p class="font-bold">{{ $llave->fase->nombre }}: {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</p>

    <ul class="space-y-1 text-sm">
        @foreach ($partidosLlave as $p)
            <li class="flex flex-wrap justify-between gap-x-3">
                <span class="text-gray-700">
                    {{ $p->fecha->etiqueta }}
                    @if ($p->id === $partido->id)
                        <strong>(este partido)</strong>
                    @endif
                </span>
                <span>
                    {{ $p->local->nombre }}
                    @if ($p->yaSeJugo())
                        <strong>{{ $p->goles_local }} - {{ $p->goles_visitante }}</strong>
                    @else
                        vs
                    @endif
                    {{ $p->visitante->nombre }}
                </span>
            </li>
        @endforeach
    </ul>

    @if ($resumen['completo'])
        @if ($esIdaVuelta)
            <p class="text-sm">Global: {{ $llave->equipoA->nombre }} <strong>{{ $resumen['a'] }}</strong> - <strong>{{ $resumen['b'] }}</strong> {{ $llave->equipoB->nombre }}</p>
        @endif

        @if ($llave->ganador)
            <p class="font-bold text-green-900">
                Pasa: {{ $llave->ganador->nombre }}
                @if ($llave->penales_a !== null)
                    (penales {{ $llave->penales_a }} - {{ $llave->penales_b }})
                @endif
            </p>
        @endif

        @if ($resumen['empatado'])
            <form method="POST" action="{{ route('admin.llaves.penales', $llave) }}" class="space-y-2 rounded-lg border border-orange-700 bg-orange-50 p-3">
                @csrf
                @method('PUT')
                <input type="hidden" name="partido_id" value="{{ $partido->id }}">
                <input type="hidden" name="volver" value="{{ $origen }}">
                <input type="hidden" name="seccion" value="{{ request('seccion') }}">

                <p class="text-sm font-bold text-orange-900">
                    {{ $esIdaVuelta ? 'Global empatado' : 'Partido empatado' }}: registra los penales
                    @unless ($llave->ganador)
                        (nadie pasa hasta que los anotes)
                    @endunless
                </p>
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
        <p class="text-sm text-gray-700">
            @if ($esIdaVuelta)
                El global se calcula, y se dice quién pasa, cuando se guarde el resultado de la vuelta.
            @else
                Quién pasa se define con el resultado de este partido.
            @endif
        </p>
    @endif
</section>
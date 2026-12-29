@extends('layouts.admin')

@section('titulo', 'Sorteo del play off')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'fase_final'])

<h1 class="text-2xl font-bold">Sorteo del play off</h1>

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($fase)
    {{-- Sorteo ya hecho --}}
    <section class="space-y-3">
        <h2 class="font-bold text-lg">Llaves</h2>

        @foreach ($llaves as $llave)
            @php $r = $resumenes[$llave->id]; @endphp
            <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
                <p class="font-bold">Llave {{ $llave->posicion }}: {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</p>

                @foreach ($llave->partidos->sortBy(fn ($p) => $p->fecha->numero) as $partido)
                    <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-2">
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
                        <a href="{{ route('admin.resultados.edit', $partido) }}" class="shrink-0 rounded-lg border border-green-800 text-green-800 px-3 py-2 text-sm font-semibold">Resultado</a>
                    </div>
                @endforeach

                @if ($r['completo'])
                    <p class="text-sm">Global: {{ $llave->equipoA->nombre }} <strong>{{ $r['a'] }}</strong> - <strong>{{ $r['b'] }}</strong> {{ $llave->equipoB->nombre }}</p>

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
                            <p class="text-sm font-bold text-orange-900">Global empatado: registra los penales</p>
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
                    <p class="text-sm text-gray-600">El global se calcula cuando se jueguen ida y vuelta.</p>
                @endif
            </div>
        @endforeach
        <p class="text-sm text-gray-700">Llaves definidas: {{ $llaves->whereNotNull('ganador_id')->count() }} de {{ $llaves->count() }}.</p>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
        <h2 class="font-bold text-lg">Programar los partidos</h2>
        <p class="text-sm text-gray-700">Elige días y horas igual que en la primera fase.</p>
        <div class="flex flex-wrap gap-3">
            @foreach ($fechas as $fecha)
                <a href="{{ route('admin.fechas.show', $fecha) }}" class="rounded-lg bg-green-800 text-white px-4 py-3 font-semibold">{{ $fecha->etiqueta }}</a>
            @endforeach
        </div>
    </section>

    @if ($campeonato->estado === 'playoff' && ! $hayJugados)
        <form method="POST" action="{{ route('admin.sorteo.destroy', $campeonato) }}"
              onsubmit="return confirm('¿Borrar el sorteo? Se eliminan las llaves y sus partidos, y podrás sortear de nuevo.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Rehacer sorteo</button>
        </form>
    @elseif ($hayJugados)
        <p class="text-sm text-gray-700">Ya hay partidos con resultado: el sorteo no se puede rehacer.</p>
    @endif

@elseif ($campeonato->estado === 'primera_fase')
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
        <p class="font-medium">El sorteo se habilita cuando termina la primera fase.</p>
        <a href="{{ route('admin.cierre.show', $campeonato) }}" class="text-green-800 underline">Ir a Cerrar primera fase</a>
    </div>

@elseif (($campeonato->cupos_playoff ?? 0) === 0)
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="font-medium">Este campeonato no tiene equipos en play off: los clasificados pasan directo a la siguiente ronda.</p>
    </div>

@elseif ($habilitado)
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
        <h2 class="font-bold text-lg">Pasan directo ({{ $directos->count() }})</h2>
        <p class="text-sm text-gray-700">
            @foreach ($directos as $fila){{ $fila['pos'] }}. {{ $fila['equipo']->nombre }}@if (! $loop->last) · @endif @endforeach
        </p>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
        <h2 class="font-bold text-lg">Van a play off ({{ $clasificados->count() }})</h2>
        <ul class="text-sm text-gray-800 list-disc pl-5">
            @foreach ($clasificados as $fila)
                <li>{{ $fila['pos'] }}. {{ $fila['equipo']->nombre }}</li>
            @endforeach
        </ul>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <h2 class="font-bold text-lg">Sorteo automático</h2>
        <p class="text-sm text-gray-700">El sistema mezcla los equipos al azar y arma las parejas. El primero de cada pareja es local en la ida.</p>
        <form method="POST" action="{{ route('admin.sorteo.automatico', $campeonato) }}"
              onsubmit="return confirm('¿Hacer el sorteo automático ahora?')">
            @csrf
            <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Sortear automáticamente</button>
        </form>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <h2 class="font-bold text-lg">Sorteo manual (papelitos)</h2>
        <p class="text-sm text-gray-700">Escribe cada pareja como salió. Cada equipo va una sola vez.</p>

        <form method="POST" action="{{ route('admin.sorteo.manual', $campeonato) }}" class="space-y-4">
            @csrf

            @for ($i = 0; $i < intdiv($clasificados->count(), 2); $i++)
                <fieldset class="space-y-2 border-t border-gray-200 pt-3">
                    <legend class="font-medium">Llave {{ $i + 1 }}</legend>
                    <div>
                        <label for="a-{{ $i }}" class="block text-sm">Local en la ida</label>
                        <select id="a-{{ $i }}" name="pares[{{ $i }}][a]" class="w-full rounded-lg border border-gray-300 bg-white p-3">
                            <option value="">Elegir equipo</option>
                            @foreach ($clasificados as $fila)
                                <option value="{{ $fila['equipo']->id }}" @selected((string) old('pares.'.$i.'.a') === (string) $fila['equipo']->id)>{{ $fila['equipo']->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="b-{{ $i }}" class="block text-sm">Local en la vuelta</label>
                        <select id="b-{{ $i }}" name="pares[{{ $i }}][b]" class="w-full rounded-lg border border-gray-300 bg-white p-3">
                            <option value="">Elegir equipo</option>
                            @foreach ($clasificados as $fila)
                                <option value="{{ $fila['equipo']->id }}" @selected((string) old('pares.'.$i.'.b') === (string) $fila['equipo']->id)>{{ $fila['equipo']->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>
            @endfor

            <button type="submit" class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Guardar sorteo manual</button>
        </form>
    </section>

@else
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="font-medium">El sorteo no está disponible en este momento.</p>
    </div>
@endif
@endsection
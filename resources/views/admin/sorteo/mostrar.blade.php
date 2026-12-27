@extends('layouts.admin')

@section('titulo', 'Sorteo del play off')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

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
            <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
                <p class="font-bold">Llave {{ $llave->posicion }}: {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</p>
                @foreach ($llave->partidos->sortBy(fn ($p) => $p->fecha->numero) as $partido)
                    <p class="text-sm text-gray-700">
                        {{ $partido->fecha->etiqueta }}:
                        {{ $partido->local->nombre }} (local) vs {{ $partido->visitante->nombre }}
                        @if ($partido->dia && $partido->hora)
                            · {{ $partido->dia->locale('es')->isoFormat('ddd D MMM') }} {{ substr($partido->hora, 0, 5) }}
                        @else
                            · sin programar
                        @endif
                    </p>
                @endforeach
            </div>
        @endforeach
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
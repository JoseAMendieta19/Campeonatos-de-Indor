@extends('layouts.admin')

@section('titulo', 'Eliminatorias')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'fase_final'])

<h1 class="text-2xl font-bold">Eliminatorias</h1>

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($campeon)
    <div class="rounded-xl border border-green-700 bg-green-50 p-4">
        <p class="text-sm text-green-900">Campeón</p>
        <p class="text-2xl font-bold text-green-900">{{ $campeon->nombre }}</p>
        @if ($terceroGanador)
            <p class="text-sm mt-1">Tercer puesto: <strong>{{ $terceroGanador->nombre }}</strong></p>
        @endif
    </div>
@endif

@foreach ($bloques as $bloque)
    <section class="space-y-3">
        <h2 class="font-bold text-lg">{{ $bloque['fase']->nombre }}</h2>

        @foreach ($bloque['llaves'] as $llave)
            @include('admin.eliminatorias._llave', ['llave' => $llave, 'r' => $bloque['resumenes'][$llave->id]])
        @endforeach

        <div class="flex flex-wrap gap-3">
            @foreach ($bloque['fechas'] as $fecha)
                <a href="{{ route('admin.fechas.show', $fecha) }}" class="rounded-lg bg-green-800 text-white px-4 py-3 text-sm font-semibold">Programar: {{ $fecha->etiqueta }}</a>
            @endforeach
        </div>
    </section>
@endforeach

@if ($siguiente['mensaje'])
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-sm text-gray-800">{{ $siguiente['mensaje'] }}</p>
    </div>

@elseif ($siguiente['participantes'])
    @php
        $participantes = $siguiente['participantes'];
        $rotuloA = $siguiente['idaVuelta'] ? 'Local en la ida' : 'Local';
        $rotuloB = $siguiente['idaVuelta'] ? 'Local en la vuelta' : 'Visitante';
    @endphp

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
        <h2 class="font-bold text-lg">Armar: {{ $siguiente['nombre'] }}</h2>
        <p class="text-sm text-gray-700">{{ $siguiente['idaVuelta'] ? 'Se juega ida y vuelta.' : 'Se juega en un solo partido.' }}</p>
        <ul class="text-sm list-disc pl-5">
            @foreach ($participantes as $p)
                <li>
                    {{ $p['equipo']->nombre }}
                    <span class="text-gray-600">
                        @if ($p['origen'] === 'directo')
                            (pasó directo, puesto {{ $p['pos'] }})
                        @elseif ($siguiente['mixto'])
                            (ganó el play off)
                        @endif
                    </span>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <h2 class="font-bold text-lg">Sorteo automático</h2>
        <form method="POST" action="{{ route('admin.eliminatorias.automatico', $campeonato) }}"
              onsubmit="return confirm('¿Armar {{ $siguiente['nombre'] }} por sorteo automático?')" class="space-y-3">
            @csrf
            @if ($siguiente['mixto'])
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="evitar_directos" value="1" class="mt-1 h-5 w-5" checked>
                    <span>Evitar que los clasificados directos se enfrenten entre sí (cada directo enfrenta a un ganador del play off).</span>
                </label>
            @endif
            <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Sortear automáticamente</button>
        </form>
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <h2 class="font-bold text-lg">Armado manual</h2>
        <form method="POST" action="{{ route('admin.eliminatorias.manual', $campeonato) }}" class="space-y-4">
            @csrf

            @if ($siguiente['mixto'])
                <label class="flex items-start gap-3 text-sm">
                    <input type="checkbox" name="evitar_directos" value="1" class="mt-1 h-5 w-5" @checked(old('evitar_directos', '1'))>
                    <span>Evitar que los clasificados directos se enfrenten entre sí.</span>
                </label>
            @endif

            @for ($i = 0; $i < intdiv($participantes->count(), 2); $i++)
                <fieldset class="space-y-2 border-t border-gray-200 pt-3">
                    <legend class="font-medium">Llave {{ $i + 1 }}</legend>
                    <div>
                        <label for="a-{{ $i }}" class="block text-sm">{{ $rotuloA }}</label>
                        <select id="a-{{ $i }}" name="pares[{{ $i }}][a]" class="w-full rounded-lg border border-gray-300 bg-white p-3">
                            <option value="">Elegir equipo</option>
                            @foreach ($participantes as $p)
                                <option value="{{ $p['equipo']->id }}" @selected((string) old('pares.'.$i.'.a') === (string) $p['equipo']->id)>{{ $p['equipo']->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="b-{{ $i }}" class="block text-sm">{{ $rotuloB }}</label>
                        <select id="b-{{ $i }}" name="pares[{{ $i }}][b]" class="w-full rounded-lg border border-gray-300 bg-white p-3">
                            <option value="">Elegir equipo</option>
                            @foreach ($participantes as $p)
                                <option value="{{ $p['equipo']->id }}" @selected((string) old('pares.'.$i.'.b') === (string) $p['equipo']->id)>{{ $p['equipo']->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </fieldset>
            @endfor

            <button type="submit" class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Guardar armado manual</button>
        </form>
    </section>
@endif

@if ($puedeRehacer)
    <form method="POST" action="{{ route('admin.eliminatorias.destroy', $campeonato) }}"
          onsubmit="return confirm('¿Borrar la última ronda armada? Se eliminan sus llaves y partidos.')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Rehacer última ronda</button>
    </form>
@endif
@endsection
@extends('layouts.admin')

@section('titulo', 'Resultado')

@section('admin')
<div>
    <a href="{{ route('admin.fechas.show', $partido->fecha) }}" class="text-sm text-green-800 underline">&larr; {{ $partido->etiqueta_fecha }}</a>
</div>

<div>
    <h1 class="text-2xl font-bold">{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</h1>
    <p class="text-sm text-gray-700">
        {{ ($partido->dia && $partido->hora) ? $partido->dia->locale('es')->isoFormat('dddd D [de] MMMM').' · '.substr($partido->hora, 0, 5) : 'Sin programar' }}
    </p>
    @if ($partido->goles_local !== null)
        <p class="mt-1 font-bold">Resultado guardado: {{ $partido->goles_local }} - {{ $partido->goles_visitante }}</p>
    @endif
</div>

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.resultados.update', $partido) }}" class="space-y-4">
    @csrf
    @method('PUT')

    @foreach ($bloques as $bloque)
        <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
            <h2 class="font-bold text-lg">{{ $bloque['equipo']->nombre }}</h2>
            <p class="text-sm text-gray-600">Goles de cada jugador</p>

            @forelse ($bloque['jugadores'] as $jugador)
                <div class="flex items-center justify-between gap-3">
                    <label for="gol-{{ $jugador->id }}" class="flex-1 min-w-0">
                        <span class="font-medium">{{ $jugador->nombre_completo }}</span>
                        <span class="block text-xs text-gray-600">{{ $jugador->categoria_nombre }}</span>
                    </label>
                    <input id="gol-{{ $jugador->id }}" name="goles[{{ $jugador->id }}]" type="number" min="0" max="20" inputmode="numeric"
                           value="{{ old('goles.'.$jugador->id, $golesPorJugador[$jugador->id] ?? 0) }}"
                           class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                </div>
            @empty
                <p class="text-sm text-gray-600">Este equipo no tiene jugadores inscritos.</p>
            @endforelse

            <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-3">
                <label for="{{ $bloque['campo'] }}" class="flex-1 text-sm">
                    <span class="font-medium">Autogoles del rival</span>
                    <span class="block text-xs text-gray-600">Suman al marcador de {{ $bloque['equipo']->nombre }}</span>
                </label>
                <input id="{{ $bloque['campo'] }}" name="{{ $bloque['campo'] }}" type="number" min="0" max="10" inputmode="numeric"
                       value="{{ old($bloque['campo'], $bloque['autogoles']) }}"
                       class="w-20 rounded-lg border border-gray-300 p-3 text-center">
            </div>
        </section>
    @endforeach

    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar resultado</button>
</form>

@if ($partido->goles_local !== null)
    <form method="POST" action="{{ route('admin.resultados.destroy', $partido) }}"
          onsubmit="return confirm('¿Borrar el resultado de este partido?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar resultado</button>
    </form>
@endif
@endsection
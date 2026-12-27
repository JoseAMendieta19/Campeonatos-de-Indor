@extends('layouts.admin')

@section('titulo', 'Fecha '.$fecha->numero)

@section('admin')
<div>
    <a href="{{ route('admin.calendario.index', $campeonato) }}" class="text-sm text-green-800 underline">&larr; Calendario de {{ $campeonato->nombre }}</a>
</div>

<div class="flex items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">Fecha {{ $fecha->numero }}</h1>
    <span class="rounded-full border px-3 py-1 text-sm font-bold {{ $fecha->publicada ? 'border-green-800 bg-green-100 text-green-900' : 'border-gray-500 text-gray-700' }}">
        {{ $fecha->publicada ? 'Publicada' : 'Borrador' }}
    </span>
</div>

<section class="space-y-2">
    @foreach ($ordenados as $partido)
                <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center justify-between gap-3">
            <div>
                <p class="font-medium">{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</p>
                <p class="text-sm text-gray-700">
                    {{ ($partido->dia && $partido->hora) ? $partido->dia->locale('es')->isoFormat('dddd D [de] MMMM').' · '.substr($partido->hora, 0, 5) : 'Sin programar' }}
                </p>
            </div>
            @if ($partido->yaSeJugo())
                <span class="text-sm font-bold">Jugado</span>
            @else
                <a href="{{ route('admin.partidos.edit', $partido) }}" class="rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold">Editar</a>
            @endif
        </article>
    @endforeach
</section>

<a href="{{ route('admin.partidos.create', $fecha) }}" class="inline-block rounded-lg border border-green-800 text-green-800 px-5 py-3 font-semibold">Agregar partido a esta fecha</a>

<form method="POST" action="{{ route('admin.fechas.programar', $fecha) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @csrf
    <h2 class="font-bold text-lg">Programar horarios</h2>

    <fieldset class="space-y-1">
        <legend class="text-sm font-medium">¿Qué partidos se juegan ese día?</legend>
        @foreach ($partidos as $partido)
            <label class="flex items-center gap-3 py-2">
                <input type="checkbox" name="partidos[]" value="{{ $partido->id }}" class="h-5 w-5"
                       @checked(in_array($partido->id, old('partidos', $sinProgramar)))>
                <span>{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</span>
            </label>
        @endforeach
        @error('partidos') <p class="text-sm text-red-700">{{ $message }}</p> @enderror
    </fieldset>

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="dia" class="block text-sm font-medium">Día</label>
            <input id="dia" name="dia" type="date" required value="{{ old('dia') }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
            @error('dia') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="hora" class="block text-sm font-medium">Hora del primer partido</label>
            <input id="hora" name="hora" type="time" required value="{{ old('hora', '16:00') }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
            @error('hora') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>

    <div>
        <label for="duracion" class="block text-sm font-medium">Minutos por partido</label>
        <input id="duracion" name="duracion" type="number" min="10" max="90" required
               value="{{ old('duracion', $campeonato->duracion_partido) }}"
               class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        @error('duracion') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
    </div>

    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Asignar horarios automáticamente</button>
</form>

<div class="flex flex-wrap gap-3">
    <form method="POST" action="{{ route('admin.fechas.publicar', $fecha) }}">
        @csrf
        <button type="submit" class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">
            {{ $fecha->publicada ? 'Ocultar esta fecha' : 'Publicar esta fecha' }}
        </button>
    </form>

    <form method="POST" action="{{ route('admin.fechas.limpiar', $fecha) }}"
          onsubmit="return confirm('¿Borrar los días y horas de esta fecha?')">
        @csrf
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar horarios</button>
    </form>
</div>
@endsection
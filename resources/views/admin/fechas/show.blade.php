@extends('layouts.admin')

@section('titulo', $fecha->titulo)

@section('admin')
@php
    $etapa = $fecha->fase->tipo === 'liga' ? 'primera' : ($fecha->fase->nombre === 'Play off' ? 'playoff' : 'final');
@endphp

<div>
    <a href="{{ route('admin.calendario.index', [$campeonato, 'etapa' => $etapa]) }}" class="text-sm text-green-800 underline">&larr; Calendario de {{ $campeonato->nombre }}</a>
</div>

<h1 class="text-2xl font-bold">{{ $fecha->titulo }}</h1>
<p class="text-sm text-gray-700">
    Aquí asignas días y horas. Para que los jugadores vean los partidos, publícalos por día en
    <a href="{{ route('admin.dias.index', $campeonato) }}" class="text-green-800 underline">Programación por días</a>.
</p>

<section class="space-y-2">
    @foreach ($ordenados as $partido)
        <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
                <p class="font-medium">{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</p>
                <p class="text-sm text-gray-700">
                    @if ($partido->yaSeJugo())
                        <strong class="text-green-900">Jugado {{ $partido->goles_local ?? '-' }}-{{ $partido->goles_visitante ?? '-' }}</strong>
                        @if ($partido->dia && $partido->hora)
                            · {{ $partido->dia->locale('es')->isoFormat('ddd D/MM') }} · {{ substr($partido->hora, 0, 5) }}
                        @endif
                    @elseif ($partido->dia && $partido->hora)
                        {{ $partido->dia->locale('es')->isoFormat('dddd D [de] MMMM') }} · {{ substr($partido->hora, 0, 5) }}
                    @else
                        Sin programar
                    @endif
                </p>
            </div>
            <div class="flex flex-col gap-2 shrink-0">
                @if ($partido->yaSeJugo())
                    <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'fecha']) }}" class="whitespace-nowrap rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold text-center">
                        <span aria-hidden="true">✓</span> Resultado {{ $partido->goles_local ?? '-' }}-{{ $partido->goles_visitante ?? '-' }}
                    </a>
                @else
                    <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'fecha']) }}" class="whitespace-nowrap rounded-lg bg-green-800 text-white px-4 py-3 font-semibold text-center">Registrar resultado</a>
                    <a href="{{ route('admin.partidos.edit', $partido) }}" class="whitespace-nowrap rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold text-center">Horario</a>
                @endif
            </div>
        </article>
    @endforeach
</section>

@php
    $todosJugados = $ordenados->every(fn ($p) => $p->yaSeJugo());
    $hayHorarioQuitable = $ordenados->contains(fn ($p) => ! $p->yaSeJugo() && $p->dia && $p->hora);
@endphp

@if ($todosJugados)
    <div class="rounded-xl border border-green-800 bg-green-100 p-4">
        <p class="font-bold text-green-900"><span aria-hidden="true">✓</span> Fecha completada</p>
        <p class="text-sm text-gray-800">Todos sus partidos ya se jugaron, así que sus horarios ya no se pueden cambiar ni borrar.</p>
    </div>
@elseif ($pendientes->isEmpty())
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-1">
        <h2 class="font-bold text-lg">Programar horarios</h2>
        <p class="text-sm text-gray-700">
            Todos los partidos pendientes de esta fecha ya tienen horario. Para cambiar uno, usa el botón <strong>Horario</strong>
            de ese partido. Para empezar de nuevo, usa <strong>Borrar horarios</strong>.
        </p>
    </div>
@else
    <form method="POST" action="{{ route('admin.fechas.programar', $fecha) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
        @csrf
        <h2 class="font-bold text-lg">Programar horarios</h2>

        <fieldset class="space-y-1">
            <legend class="text-sm font-medium">¿Qué partidos se juegan ese día? (solo los que aún no tienen horario)</legend>
            @foreach ($pendientes as $partido)
                <label class="flex items-center gap-3 py-2">
                    <input type="checkbox" name="partidos[]" value="{{ $partido->id }}" class="h-5 w-5"
                           @checked(in_array($partido->id, old('partidos', $pendientes->pluck('id')->all())))>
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
@endif

@if ($hayHorarioQuitable)
    <div class="flex flex-wrap gap-3">
        <form method="POST" action="{{ route('admin.fechas.limpiar', $fecha) }}"
              onsubmit="return confirm('¿Borrar los días y horas de esta fecha? Los partidos ya jugados no se tocan.')">
            @csrf
            <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar horarios</button>
        </form>
    </div>
@endif
@endsection
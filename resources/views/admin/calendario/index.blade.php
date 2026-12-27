@extends('layouts.admin')

@section('titulo', 'Calendario')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

<h1 class="text-2xl font-bold">Calendario de la primera fase</h1>

@if (! $fase)
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <p>Hay <strong>{{ $equipos->count() }}</strong> equipos inscritos.</p>
        <p class="text-sm text-gray-700">
            Al generar el calendario, el sistema arma el todos contra todos (una vuelta) con los equipos mezclados al azar.
            Genera el calendario cuando ya estén inscritos todos los equipos.
        </p>
        <form method="POST" action="{{ route('admin.calendario.generar', $campeonato) }}">
            @csrf
            <button type="submit" class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Generar calendario</button>
        </form>
    </div>
@else
    <p class="text-sm text-gray-700">
        {{ $fechas->count() }} fechas · {{ $fechas->sum(fn ($f) => $f->partidos->count()) }} partidos
    </p>
        @if (count($faltan) === 0)
        <p class="rounded-lg border border-green-800 bg-green-100 p-3 text-sm font-medium">Todos los equipos se enfrentan entre sí una vez.</p>
    @else
        <div class="rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm">
            <p class="font-bold">Faltan {{ count($faltan) }} cruces:</p>
            <ul class="list-disc pl-5">
                @foreach ($faltan as $cruce)
                    <li>{{ $cruce }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @foreach ($fechas as $fecha)
                <article class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
            <div class="flex items-center justify-between gap-3">
                <h2 class="font-bold text-lg">
                    Fecha {{ $fecha->numero }}
                    <span class="ml-2 text-xs font-bold text-gray-700">{{ $fecha->publicada ? 'Publicada' : 'Borrador' }}</span>
                </h2>
                <a href="{{ route('admin.fechas.show', $fecha) }}" class="rounded-lg bg-green-800 text-white px-4 py-3 font-semibold">Abrir</a>
            </div>

            <ul class="space-y-1">
                @foreach ($fecha->partidos as $partido)
                    <li class="flex justify-between gap-2 text-sm">
                        <span>{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</span>
                        <span class="text-gray-600 shrink-0">{{ ($partido->dia && $partido->hora) ? $partido->dia->locale('es')->isoFormat('ddd D/MM').' · '.substr($partido->hora, 0, 5) : 'Sin programar' }}</span>
                    </li>
                @endforeach
            </ul>

            @if ($descansan[$fecha->id])
                <p class="text-sm text-gray-600">Descansa: {{ $descansan[$fecha->id] }}</p>
            @endif
        </article>
    @endforeach

    <form method="POST" action="{{ route('admin.calendario.reiniciar', $campeonato) }}"
          onsubmit="return confirm('¿Borrar todo el calendario y empezar de nuevo?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar calendario y generarlo de nuevo</button>
    </form>
@endif
@endsection
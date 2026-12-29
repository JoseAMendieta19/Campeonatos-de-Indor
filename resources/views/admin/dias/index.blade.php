@extends('layouts.admin')

@section('titulo', 'Programación por días')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'calendario'])

<h1 class="text-2xl font-bold">Programación por días</h1>
<p class="text-sm text-gray-700">Cada día reúne los partidos de todas las fechas. Los jugadores solo ven los días que publiques.</p>

@if ($sinProgramar > 0)
    <p class="rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm">
        Hay {{ $sinProgramar }} partidos sin día. Prográmalos desde el
        <a href="{{ route('admin.calendario.index', $campeonato) }}" class="underline font-semibold">calendario</a>.
    </p>
@endif

@forelse ($dias as $dia)
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-lg">{{ $dia['titulo'] }}</h2>
                <p class="text-sm font-semibold text-gray-700">
                    {{ $dia['sinPublicar'] === 0 ? 'Publicado' : ($dia['sinPublicar'] === $dia['partidos']->count() ? 'Borrador' : 'Publicado a medias: faltan '.$dia['sinPublicar']) }}
                </p>
            </div>
            <form method="POST" action="{{ route('admin.dias.publicar', [$campeonato, $dia['valor']]) }}">
                @csrf
                <button type="submit" class="rounded-lg px-4 py-3 font-semibold {{ $dia['sinPublicar'] === 0 ? 'border border-gray-500 text-gray-800' : 'bg-orange-700 text-white' }}">
                    {{ $dia['sinPublicar'] === 0 ? 'Ocultar día' : 'Publicar día' }}
                </button>
            </form>
        </div>

        <ul class="space-y-1">
            @foreach ($dia['partidos'] as $partido)
                                <li class="flex items-center justify-between gap-2 text-sm">
                    <span>
                        {{ substr($partido->hora, 0, 5) }} · {{ $partido->local->nombre }}
                        {{ $partido->goles_local !== null ? $partido->goles_local.' - '.$partido->goles_visitante : 'vs' }}
                        {{ $partido->visitante->nombre }}
                    </span>
                    <span class="flex items-center gap-2 shrink-0">
                        <span class="text-gray-600">{{ $partido->etiqueta_fecha }}</span>
                        <a href="{{ route('admin.resultados.edit', $partido) }}" class="rounded-lg border border-green-800 text-green-800 px-3 py-3 font-semibold">Resultado</a>
                    </span>
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Todavía no has programado ningún partido. Hazlo desde el calendario.
    </div>
@endforelse
@endsection
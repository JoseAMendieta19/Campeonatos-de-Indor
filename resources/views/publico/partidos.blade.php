@extends('layouts.publico')

@section('titulo', 'Partidos')

@section('publico')
<h1 class="text-2xl font-bold">Partidos</h1>

@if ($vacio)
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Todavía no se han publicado partidos. Vuelve pronto.
    </div>
@else
    <div class="flex gap-2 overflow-x-auto pb-1">
        @foreach ($chips as $chip)
            <a href="{{ route('publico.partidos', [$campeonato->slug, $chip['valor']]) }}"
               @if ($chip['valor'] === $actual) aria-current="page" @endif
               class="shrink-0 min-h-11 flex items-center rounded-full border border-green-800 px-4 text-sm font-semibold {{ $chip['valor'] === $actual ? 'bg-green-800 text-white' : 'bg-white text-green-900' }}">
                {{ $chip['etiqueta'] }}
            </a>
        @endforeach
    </div>

    <h2 class="text-xl font-bold">{{ $titulo }}</h2>
        <p class="text-sm text-gray-700">Toca un partido para ver los goles y las tarjetas.</p>

    @foreach ($partidosDelDia as $partido)
            <a href="{{ route('publico.partido', [$campeonato->slug, $partido->id]) }}" class="block bg-white rounded-xl border border-gray-200 p-3 space-y-1">
            <p class="flex items-center justify-between gap-2 text-xs font-semibold text-gray-600">
                <span>{{ substr($partido->hora, 0, 5) }}</span>
                <span>{{ $partido->etiqueta_fecha }}</span>
            </p>
            <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                <span class="font-semibold text-right">{{ $partido->local->nombre }}</span>
                <span class="min-w-14 text-center text-xl font-bold">{{ $partido->goles_local !== null ? $partido->goles_local.' - '.$partido->goles_visitante : 'vs' }}</span>
                <span class="font-semibold">{{ $partido->visitante->nombre }}</span>
            </div>
                    @if ($partido->estado === 'no_presentacion')
                <p class="text-xs font-semibold text-red-800 text-center">Ganó 3-0 por no presentación del rival</p>
            @endif
        </a>
    @endforeach
@endif
@endsection
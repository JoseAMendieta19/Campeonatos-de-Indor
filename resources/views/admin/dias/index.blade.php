@extends('layouts.admin')

@section('titulo', 'Publicar')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'calendario'])

@php
    $porPublicar = $secciones['publicar']['dias']->count();
@endphp

<h1 class="text-2xl font-bold">Publicar partidos</h1>
<p class="text-sm text-gray-700">Cada día reúne los partidos de todas las fechas. Los jugadores solo ven los días que publiques.</p>

@if ($sinProgramar > 0)
    <p class="rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm">
        Hay {{ $sinProgramar }} partidos sin día. Prográmalos desde el
        <a href="{{ route('admin.calendario.index', $campeonato) }}" class="underline font-semibold">calendario</a>.
    </p>
@endif

@if ($porPublicar > 0 && $seccion !== 'publicar')
    <a href="{{ route('admin.dias.index', [$campeonato, 'seccion' => 'publicar']) }}"
       class="block rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm font-semibold text-orange-900">
        Tienes {{ $porPublicar }} {{ $porPublicar === 1 ? 'día' : 'días' }} por publicar. Toca para verlos.
    </a>
@endif

<nav aria-label="Secciones de publicación" class="flex gap-2">
    @foreach ($secciones as $clave => $datos)
        @php
            $cantidad = $datos['dias']->count();
            $activa = $clave === $seccion;
        @endphp
        <a href="{{ route('admin.dias.index', [$campeonato, 'seccion' => $clave]) }}"
           @if ($activa) aria-current="page" @endif
           class="flex-1 min-h-11 rounded-lg border px-2 py-2 text-center text-sm font-semibold {{ $activa ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
            {{ $datos['nombre'] }}
            <span class="ml-1 inline-block min-w-6 rounded-full px-2 text-xs font-bold {{ $clave === 'publicar' && $cantidad > 0 ? 'bg-orange-700 text-white' : ($activa ? 'bg-white text-green-900' : 'bg-gray-200 text-gray-800') }}">{{ $cantidad }}</span>
        </a>
    @endforeach
</nav>

@forelse ($secciones[$seccion]['dias'] as $dia)
    @php
        $total = $dia['partidos']->count();
        $conResultado = $total - $dia['sinResultado'];
        $estadoPublicacion = $dia['sinPublicar'] === 0
            ? 'Publicado'
            : ($dia['sinPublicar'] === $total ? 'Borrador' : 'Publicado a medias: faltan '.$dia['sinPublicar']);
    @endphp

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-lg">{{ $dia['titulo'] }}</h2>
                <p class="text-sm font-semibold text-gray-700">{{ $estadoPublicacion }} · {{ $conResultado }} de {{ $total }} con resultado</p>
            </div>
            <form method="POST" action="{{ route('admin.dias.publicar', [$campeonato, $dia['valor']]) }}">
                @csrf
                <input type="hidden" name="seccion" value="{{ $seccion }}">
                <button type="submit" class="whitespace-nowrap rounded-lg px-4 py-3 font-semibold {{ $dia['sinPublicar'] === 0 ? 'border border-gray-500 text-gray-800' : 'bg-orange-700 text-white' }}">
                    {{ $dia['sinPublicar'] === 0 ? 'Ocultar día' : 'Publicar día' }}
                </button>
            </form>
        </div>

        <ul class="space-y-3">
            @foreach ($dia['partidos'] as $partido)
                <li class="flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <span class="text-gray-600">{{ substr($partido->hora ?? '', 0, 5) }}</span> ·
                        {{ $partido->local->nombre }}
                        <strong>{{ $partido->yaSeJugo() ? ($partido->goles_local ?? '-').' - '.($partido->goles_visitante ?? '-') : 'vs' }}</strong>
                        {{ $partido->visitante->nombre }}
                        <span class="block text-xs text-gray-600">{{ $partido->etiqueta_fecha }}</span>
                    </span>

                    @if ($partido->yaSeJugo())
                        <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'dias', 'seccion' => $seccion]) }}"
                           class="shrink-0 whitespace-nowrap rounded-lg border border-green-800 px-4 py-3 text-center font-semibold text-green-800">
                            <span aria-hidden="true">✓</span> Resultado {{ $partido->goles_local ?? '-' }}-{{ $partido->goles_visitante ?? '-' }}
                        </a>
                    @else
                        <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'dias', 'seccion' => $seccion]) }}"
                           class="shrink-0 whitespace-nowrap rounded-lg bg-green-800 px-4 py-3 text-center font-semibold text-white">
                            Registrar resultado
                        </a>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        @if ($seccion === 'publicar')
            No hay días por publicar.
        @elseif ($seccion === 'resultados')
            No hay días publicados con resultados pendientes.
        @else
            Todavía no hay días terminados.
        @endif
    </div>
@endforelse
@endsection
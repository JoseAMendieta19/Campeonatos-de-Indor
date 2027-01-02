@extends('layouts.admin')

@section('titulo', $campeonato->nombre)

@section('admin')
@php
    $etapa = match ($campeonato->estado) {
        'primera_fase' => 'Primera fase en juego',
        'primera_fase_cerrada' => 'Primera fase cerrada',
        'playoff' => 'Play off',
        'cuartos' => 'Cuartos de final',
        'semifinal' => 'Semifinales',
        'final' => 'Final',
        default => 'Eliminatorias',
    };
@endphp

<div class="flex items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campeonatos.index') }}" class="text-sm text-green-800 underline">&larr; Todos los campeonatos</a>
        <h1 class="text-2xl font-bold mt-1">{{ $campeonato->nombre }}</h1>
        <p class="text-sm text-gray-700">Etapa: <strong>{{ $etapa }}</strong></p>
    </div>
    <a href="{{ route('admin.campeonatos.edit', $campeonato) }}" class="shrink-0 rounded-lg border border-gray-500 px-4 py-3 text-sm font-semibold text-gray-800">
        <span aria-hidden="true">⚙</span> Configuración
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-200 p-3 space-y-2">
    <h2 id="titulo-enlace" class="font-bold">Enlace para los jugadores</h2>
    <div class="flex items-center gap-2">
        <input id="enlace-publico" type="text" readonly aria-labelledby="titulo-enlace"
               value="{{ route('publico.campeonato', $campeonato->slug) }}"
               onclick="this.select()"
               class="min-w-0 flex-1 h-11 truncate rounded-lg border border-gray-300 bg-gray-50 px-3 text-sm">
        <button type="button" aria-label="Copiar enlace"
                onclick="var b = this; navigator.clipboard.writeText('{{ route('publico.campeonato', $campeonato->slug) }}'); b.textContent = '¡Copiado!'; setTimeout(function () { b.textContent = 'Copiar'; }, 2000)"
                class="shrink-0 h-11 min-w-24 rounded-lg bg-green-800 px-3 text-sm font-semibold text-white">Copiar</button>
        <a href="{{ route('publico.campeonato', $campeonato->slug) }}" target="_blank" rel="noopener" aria-label="Ver como jugador"
           class="shrink-0 h-11 flex items-center rounded-lg border border-green-800 px-3 text-sm font-semibold text-green-800">Ver</a>
    </div>
</div>

<h2 class="pt-2 text-xs font-bold uppercase tracking-wide text-gray-600">Preparación</h2>

<a href="{{ route('admin.equipos.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-3">
    <h3 class="font-bold text-lg">Equipos y cupos</h3>
    <p class="text-sm text-gray-600">
        {{ $campeonato->equipos_count }} inscritos ·
        {{ $campeonato->cupos_directos === null ? 'cupos sin definir' : 'cupos definidos' }}
    </p>
</a>

<h2 class="pt-2 text-xs font-bold uppercase tracking-wide text-gray-600">Torneo en juego</h2>

<a href="{{ route('admin.calendario.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-3">
    <h3 class="font-bold text-lg">Calendario y programación</h3>
    <p class="text-sm text-gray-600">Fechas, partidos y días publicados</p>
</a>

<a href="{{ route('admin.tabla.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-3">
    <h3 class="font-bold text-lg">Tabla y goleadores</h3>
    <p class="text-sm text-gray-600">Posiciones, empates y máximos anotadores</p>
</a>

<a href="{{ route('admin.tarjetas.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-3">
    <h3 class="font-bold text-lg">Tarjetas y cobros</h3>
    <p class="text-sm text-gray-600">Amarillas, rojas y lo que debe cada equipo</p>
</a>

<h2 class="pt-2 text-xs font-bold uppercase tracking-wide text-gray-600">Fase final</h2>

<a href="{{ $campeonato->estado === 'primera_fase_cerrada' && ($campeonato->cupos_playoff ?? 0) > 0 ? route('admin.sorteo.show', $campeonato) : (in_array($campeonato->estado, ['primera_fase', 'primera_fase_cerrada'], true) ? route('admin.cierre.show', $campeonato) : route('admin.eliminatorias.show', $campeonato)) }}"
   class="block bg-white rounded-xl border border-gray-200 p-3">
    <h3 class="font-bold text-lg">Eliminatorias y play off</h3>
    <p class="text-sm text-gray-600">{{ $etapa }} · cierre, play off y llaves</p>
</a>
@endsection
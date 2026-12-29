@extends('layouts.admin')

@section('titulo', $campeonato->nombre)

@section('admin')
<div class="flex items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campeonatos.index') }}" class="text-sm text-green-800 underline">&larr; Todos los campeonatos</a>
        <h1 class="text-2xl font-bold mt-1">{{ $campeonato->nombre }}</h1>
    </div>
    <a href="{{ route('admin.campeonatos.edit', $campeonato) }}" class="shrink-0 rounded-lg border border-gray-500 px-4 py-3 text-sm font-semibold text-gray-800">
        <span aria-hidden="true">⚙</span> Configuración
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
    <h2 class="font-bold">Enlace para los jugadores</h2>
    <input type="text" readonly value="{{ route('publico.campeonato', $campeonato->slug) }}"
           aria-label="Enlace público"
           class="w-full rounded-lg border border-gray-300 bg-gray-50 p-3 text-sm">
    <div class="flex gap-2">
        <button type="button"
                onclick="navigator.clipboard.writeText('{{ route('publico.campeonato', $campeonato->slug) }}'); this.textContent = '¡Copiado!'"
                class="rounded-lg bg-green-800 text-white px-4 py-3 font-semibold">Copiar enlace</button>
        <a href="{{ route('publico.campeonato', $campeonato->slug) }}" target="_blank" rel="noopener"
           class="rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold">Ver como jugador</a>
    </div>
</div>

<a href="{{ route('admin.equipos.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Equipos</h2>
    <p class="text-gray-600">{{ $campeonato->equipos_count }} inscritos</p>
</a>
<a href="{{ route('admin.calendario.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Calendario</h2>
    <p class="text-gray-600">Fechas y partidos de la primera fase</p>
</a>
<a href="{{ route('admin.dias.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Programación por días</h2>
    <p class="text-gray-600">Publica lo que ven los jugadores, día por día</p>
</a>
<a href="{{ route('admin.tabla.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Tabla y goleadores</h2>
    <p class="text-gray-600">Posiciones, empates y máximos anotadores</p>
</a>
<a href="{{ route('admin.tarjetas.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Tarjetas y cobros</h2>
    <p class="text-gray-600">Amarillas, rojas y lo que debe cada equipo</p>
</a>
<a href="{{ route('admin.cupos.edit', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Cupos</h2>
    <p class="text-gray-600">Cuántos pasan directo, van a play off o quedan eliminados</p>
</a>
<a href="{{ route('admin.cierre.show', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Cerrar primera fase</h2>
    <p class="text-gray-600">
        @if ($campeonato->estado === 'primera_fase')
            Revisa si todo está listo y cierra la fase
        @elseif ($campeonato->estado === 'primera_fase_cerrada')
            Primera fase cerrada · sorteo habilitado
        @else
            Primera fase terminada
        @endif
    </p>
</a>
<a href="{{ route('admin.sorteo.show', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Sorteo del play off</h2>
    <p class="text-gray-600">
        @if ($campeonato->estado === 'primera_fase')
            Se habilita al cerrar la primera fase
        @elseif ($campeonato->estado === 'primera_fase_cerrada')
            Habilitado: sortea las llaves
        @else
            Llaves y programación del play off
        @endif
    </p>
</a>
<a href="{{ route('admin.eliminatorias.show', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Eliminatorias</h2>
    <p class="text-gray-600">Cuartos, semifinales, final y tercer puesto</p>
</a>
@endsection
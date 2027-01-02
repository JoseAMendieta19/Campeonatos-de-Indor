@extends('layouts.publico')

@section('titulo', $campeonato->nombre)

@section('publico')
<h1 class="text-2xl font-bold">Equipos inscritos ({{ $equipos->count() }})</h1>

@forelse ($equipos as $equipo)
    <a href="{{ route('publico.equipo', [$campeonato->slug, $equipo]) }}"
       class="flex items-center gap-3 bg-white rounded-xl border border-gray-200 p-4">
        @include('publico._escudo', ['equipo' => $equipo, 'clase' => 'h-14 w-14'])
        <div class="min-w-0">
            <h2 class="font-bold text-lg leading-tight">{{ $equipo->nombre }}</h2>
            <p class="text-sm text-gray-600">DT: {{ $equipo->dt_nombre }}</p>
            <p class="text-sm text-gray-600">{{ $equipo->jugadores_count }} jugadores</p>
        </div>
    </a>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Todavía no hay equipos inscritos en este campeonato.
    </div>
@endforelse
@endsection
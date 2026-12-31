@extends('layouts.admin')

@section('titulo', 'Tabla y goleadores')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

<nav aria-label="Secciones" class="flex gap-2">
    <a href="{{ url()->current() }}"
       @if ($seccion === 'tabla') aria-current="page" @endif
       class="flex-1 min-h-11 flex items-center justify-center rounded-lg border px-2 py-2 text-sm font-semibold {{ $seccion === 'tabla' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Tabla de posiciones
    </a>
    <a href="{{ url()->current() }}?seccion=goleadores"
       @if ($seccion === 'goleadores') aria-current="page" @endif
       class="flex-1 min-h-11 flex items-center justify-center rounded-lg border px-2 py-2 text-sm font-semibold {{ $seccion === 'goleadores' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Goleadores
    </a>
</nav>

@if ($seccion === 'tabla')
    <h1 class="text-2xl font-bold">Tabla de posiciones</h1>

    @if ($filas->contains('empatado', true))
        <div class="rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm">
            Hay equipos empatados en puntos, diferencia de gol y goles a favor. Para decidir quién va primero, ponle un
            <strong>orden de desempate</strong> (1 sale primero) a cada uno en
            <a href="{{ route('admin.equipos.index', $campeonato) }}" class="underline font-semibold">Equipos &rarr; Editar</a>.
        </div>
    @endif

    @include('partials.tabla', ['filas' => $filas, 'admin' => true])
@else
    <h1 class="text-2xl font-bold">Goleadores</h1>

    @include('partials.goleadores', ['goleadores' => $goleadores])
@endif
@endsection
@extends('layouts.admin')

@section('titulo', 'Tabla y goleadores')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

<h1 class="text-2xl font-bold">Tabla de posiciones</h1>

@if ($filas->contains('empatado', true))
    <div class="rounded-lg border border-orange-700 bg-orange-100 p-3 text-sm">
        Hay equipos empatados en puntos, diferencia de gol y goles a favor. Para decidir quién va primero, ponle un
        <strong>orden de desempate</strong> (1 sale primero) a cada uno en
        <a href="{{ route('admin.equipos.index', $campeonato) }}" class="underline font-semibold">Equipos &rarr; Editar</a>.
    </div>
@endif

@include('partials.tabla', ['filas' => $filas, 'admin' => true])

<h2 class="text-2xl font-bold pt-2">Goleadores</h2>

@include('partials.goleadores', ['goleadores' => $goleadores])
@endsection
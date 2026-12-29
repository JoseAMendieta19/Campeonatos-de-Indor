@extends('layouts.admin')

@section('titulo', 'Equipos')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'equipos'])

<div class="flex items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">Equipos ({{ $equipos->count() }})</h1>
    <a href="{{ route('admin.equipos.create', $campeonato) }}" class="rounded-lg bg-orange-700 text-white px-4 py-3 font-semibold">Inscribir equipo</a>
</div>

@if ($equipos->isNotEmpty())
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-sm text-gray-600">Inscripciones por cobrar (solo tú lo ves)</p>
        <p class="text-2xl font-bold">${{ number_format($porCobrar, 2) }}</p>
    </div>
@endif

@forelse ($equipos as $equipo)
        <article class="bg-white rounded-xl border border-gray-200 p-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-lg">{{ $equipo->nombre }}</h2>
            <p class="text-sm text-gray-600">DT: {{ $equipo->dt_nombre }} ({{ $equipo->dt_edad }} años)</p>
            <p class="text-sm">
                Inscripción ${{ number_format($equipo->valor_inscripcion, 2) }} ·
                <strong>{{ $equipo->inscripcion_pagada ? 'Pagó' : 'Debe' }}</strong>
            </p>
        </div>
        <div class="flex flex-col gap-2">
            <a href="{{ route('admin.jugadores.index', $equipo) }}" class="rounded-lg bg-green-800 text-white px-4 py-3 font-semibold text-center">Jugadores ({{ $equipo->jugadores_count }})</a>
            <a href="{{ route('admin.equipos.edit', $equipo) }}" class="rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold text-center">Editar</a>
        </div>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Aún no hay equipos. Pulsa "Inscribir equipo" para agregar el primero.
    </div>
@endforelse
@endsection
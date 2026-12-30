@extends('layouts.admin')

@section('titulo', 'Equipos')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

@include('admin.partials.pestanas', ['grupo' => 'equipos'])

@if (session('error'))
    <p class="mb-3 rounded-lg bg-red-100 p-3 text-sm text-red-800" role="alert">{{ session('error') }}</p>
@endif

@if ($campeonato->estado === 'primera_fase')
    <a href="{{ route('admin.equipos.create', $campeonato) }}" class="block rounded-lg bg-green-800 px-5 py-3 text-center font-semibold text-white sm:inline-block">Inscribir equipo</a>
@else
    <p class="rounded-lg bg-gray-100 p-3 text-sm text-gray-700">
        La primera fase ya se cerró: no se pueden inscribir más equipos.
    </p>
@endif

@if ($equipos->isNotEmpty())
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-sm text-gray-600">Inscripciones por cobrar (solo tú lo ves)</p>
        <p class="text-2xl font-bold">${{ number_format($porCobrar, 2) }}</p>
    </div>
@endif

@forelse ($equipos as $equipo)
    <article class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3 min-w-0">
            @if ($equipo->url_escudo)
                <img src="{{ $equipo->url_escudo }}" alt="Escudo de {{ $equipo->nombre }}" class="h-14 w-14 shrink-0 rounded-full bg-gray-100 object-cover">
            @else
                <div aria-hidden="true" class="grid h-14 w-14 shrink-0 place-items-center rounded-full bg-gray-200 font-bold text-gray-700">{{ $equipo->iniciales }}</div>
            @endif

            <div class="min-w-0">
                <h2 class="font-bold text-lg">{{ $equipo->nombre }}</h2>
                <p class="text-sm text-gray-600"><strong>DT:</strong> {{ $equipo->dt_nombre }}</p>
                <p class="text-sm">
                    Inscripción ${{ number_format($equipo->valor_inscripcion, 2) }} ·
                    @if ((float) $equipo->valor_inscripcion <= 0)
                        Sin costo
                    @elseif ($equipo->debe <= 0)
                        <strong>Pagó</strong>
                    @elseif ((float) $equipo->valor_pagado > 0)
                        Pagó ${{ number_format($equipo->valor_pagado, 2) }} · <strong>Debe ${{ number_format($equipo->debe, 2) }}</strong>
                    @else
                        <strong>Debe ${{ number_format($equipo->debe, 2) }}</strong>
                    @endif
                </p>
            </div>
        </div>

        <div class="flex shrink-0 gap-2">
            <a href="{{ route('admin.jugadores.index', $equipo) }}" class="flex-1 sm:flex-none whitespace-nowrap rounded-lg bg-green-800 px-4 py-3 text-center font-semibold text-white">Jugadores ({{ $equipo->jugadores_count }})</a>
            <a href="{{ route('admin.equipos.edit', $equipo) }}" class="flex-1 sm:flex-none whitespace-nowrap rounded-lg border border-green-800 px-4 py-3 text-center font-semibold text-green-800">Editar</a>
        </div>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        @if ($campeonato->estado === 'primera_fase')
            Aún no hay equipos. Pulsa "Inscribir equipo" para agregar el primero.
        @else
            Este campeonato no tiene equipos inscritos.
        @endif
    </div>
@endforelse
@endsection
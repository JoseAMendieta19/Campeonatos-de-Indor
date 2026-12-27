@extends('layouts.admin')

@section('titulo', 'Tarjetas y cobros')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

<h1 class="text-2xl font-bold">Tarjetas y cobros</h1>

<div class="bg-white rounded-xl border border-gray-200 p-4">
    <p class="text-sm text-gray-600">Por cobrar (solo tú lo ves)</p>
    <p class="text-2xl font-bold">${{ number_format($porCobrar, 2) }}</p>
    <p class="text-xs text-gray-600 mt-1">
        Amarilla ${{ number_format($campeonato->precio_amarilla, 2) }} · Roja ${{ number_format($campeonato->precio_roja, 2) }}.
        Puedes cambiar estos valores en Editar campeonato; las tarjetas ya registradas conservan su valor.
    </p>
</div>

@forelse ($resumen as $fila)
    <a href="{{ route('admin.tarjetas.equipo', $fila['equipo']) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
        <div class="flex items-center justify-between gap-3">
            <div>
                <h2 class="font-bold text-lg">{{ $fila['equipo']->nombre }}</h2>
                <p class="text-sm text-gray-700">
                    @if ($fila['pendientes'] > 0)
                        {{ $fila['amarillas'] }} amarillas · {{ $fila['rojas'] }} rojas pendientes
                    @else
                        Al día
                    @endif
                </p>
            </div>
            <span class="text-xl font-bold">${{ number_format($fila['monto'], 2) }}</span>
        </div>
    </a>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        No hay tarjetas pendientes de cobro.
    </div>
@endforelse

<p class="text-sm">
    @if ($verPagadas)
        <a href="{{ route('admin.tarjetas.index', $campeonato) }}" class="text-green-800 underline">Ocultar los equipos que ya pagaron</a>
    @else
        <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'ver_pagadas' => 1]) }}" class="text-green-800 underline">Mostrar también los equipos que ya pagaron</a>
    @endif
</p>
@endsection
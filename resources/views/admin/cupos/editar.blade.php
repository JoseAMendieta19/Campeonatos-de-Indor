@extends('layouts.admin')

@section('titulo', 'Cupos')

@section('admin')
@php
    $cerrada = $campeonato->estado !== 'primera_fase';
    $guardado = $campeonato->cupos_directos !== null;
    $resumenGuardado = $guardado
        ? "Guardado: {$campeonato->cupos_directos} directos · {$campeonato->cupos_playoff} a play off · {$campeonato->cupos_eliminados} eliminados. Llegarían "
            .($campeonato->cupos_directos + intdiv($campeonato->cupos_playoff, 2)).' equipos a la siguiente ronda.'
        : '';
@endphp

<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

@include('admin.partials.pestanas', ['grupo' => 'equipos'])

<h1 class="text-2xl font-bold">Cupos de la primera fase</h1>

@if ($cerrada)
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <p>Equipos inscritos: <strong>{{ $total }}</strong></p>

        @if ($guardado)
            <ul class="text-sm space-y-1">
                <li>Pasan directo: <strong>{{ $campeonato->cupos_directos }}</strong></li>
                <li>Van a play off: <strong>{{ $campeonato->cupos_playoff }}</strong></li>
                <li>Quedan eliminados: <strong>{{ $campeonato->cupos_eliminados }}</strong></li>
            </ul>
        @else
            <p class="text-sm text-gray-700">No se definieron cupos.</p>
        @endif
    </div>

    <div class="rounded-xl border border-orange-700 bg-orange-100 p-4 space-y-1">
        <p class="font-bold">Los cupos ya no se pueden cambiar</p>
        <p class="text-sm">
            La primera fase está cerrada. Si necesitas cambiarlos, reabre la primera fase en
            <a href="{{ route('admin.cierre.show', $campeonato) }}" class="underline font-semibold">Cerrar fase</a>
            (solo se puede antes del sorteo del play off).
        </p>
    </div>
@else
    <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-1">
        <p>Equipos inscritos: <strong>{{ $total }}</strong></p>
        @if ($eliminadosPorFaltas > 0)
            <p class="text-sm">Ya eliminados por no presentaciones: <strong>{{ $eliminadosPorFaltas }}</strong></p>
        @endif
        <p class="text-sm text-gray-700">
            Recomendación: <strong>{{ $recomendado['directos'] }}</strong> directos ·
            <strong>{{ $recomendado['playoff'] }}</strong> a play off ·
            <strong>{{ $recomendado['eliminados'] }}</strong> eliminados
        </p>
        <button type="button" data-rellenar="{{ json_encode($recomendado) }}" class="text-sm text-green-800 underline">Usar la recomendación</button>
        <p class="text-xs text-gray-600">Es solo una sugerencia. Tú decides los números finales.</p>
    </div>

    <form method="POST" action="{{ route('admin.cupos.update', $campeonato) }}"
          data-edicion-controlada
          data-inicio="{{ ($guardado && ! $errors->any()) ? 'bloqueado' : 'edicion' }}"
          data-nuevo="{{ $guardado ? '0' : '1' }}"
          class="space-y-4 bg-white rounded-xl border border-gray-200 p-4">
        @csrf
        @method('PUT')

        <p data-estado-edicion hidden class="rounded-lg px-3 py-2 text-sm font-semibold"></p>
        <div data-mensaje-global hidden aria-live="polite"></div>

        <div>
            <label for="directos" class="block font-medium">Pasan directo</label>
            <input id="directos" name="directos" type="number" min="0" inputmode="numeric" required
                   value="{{ old('directos', $valores['directos']) }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
            <p data-error-para="directos" class="mt-1 text-sm text-red-700 empty:hidden">@error('directos'){{ $message }}@enderror</p>
        </div>

        <div>
            <label for="playoff" class="block font-medium">Van a play off</label>
            <input id="playoff" name="playoff" type="number" min="0" inputmode="numeric" required
                   value="{{ old('playoff', $valores['playoff']) }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
            <p class="text-xs text-gray-600 mt-1">Número par: se juegan por parejas, ida y vuelta.</p>
            <p data-error-para="playoff" class="mt-1 text-sm text-red-700 empty:hidden">@error('playoff'){{ $message }}@enderror</p>
        </div>

        <div>
            <label for="eliminados" class="block font-medium">Quedan eliminados</label>
            <input id="eliminados" name="eliminados" type="number" min="0" inputmode="numeric" required
                   value="{{ old('eliminados', $valores['eliminados']) }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3 disabled:bg-gray-100 disabled:text-gray-700">
            <p data-error-para="eliminados" class="mt-1 text-sm text-red-700 empty:hidden">@error('eliminados'){{ $message }}@enderror</p>
        </div>

        <div class="flex flex-wrap gap-3">
            <button type="button" data-accion="editar" hidden class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Editar</button>
            <button type="submit" data-accion="guardar" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold disabled:opacity-60">Guardar cupos</button>
            <a href="{{ route('admin.campeonatos.show', $campeonato) }}" data-accion="cancelar" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
        </div>
    </form>
@endif

<p data-actualizar="resumen" class="text-sm text-gray-700 empty:hidden">{{ $resumenGuardado }}</p>

@unless ($cerrada)
    @include('admin.partials.edicion-controlada')
@endunless
@endsection
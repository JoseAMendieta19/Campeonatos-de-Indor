@extends('layouts.admin')

@section('titulo', 'Cupos')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

@include('admin.partials.pestanas', ['grupo' => 'equipos'])

<h1 class="text-2xl font-bold">Cupos de la primera fase</h1>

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
    <a href="{{ route('admin.cupos.edit', ['campeonato' => $campeonato, 'sugerido' => 1]) }}" class="inline-block text-sm text-green-800 underline">Usar la recomendación</a>
    <p class="text-xs text-gray-600">Es solo una sugerencia (busca 8 equipos en cuartos). Tú decides los números finales.</p>
</div>

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('admin.cupos.update', $campeonato) }}" class="space-y-4 bg-white rounded-xl border border-gray-200 p-4">
    @csrf
    @method('PUT')

    <div>
        <label for="directos" class="block font-medium">Pasan directo</label>
        <input id="directos" name="directos" type="number" min="0" inputmode="numeric" required
               value="{{ old('directos', $valores['directos']) }}" class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    </div>

    <div>
        <label for="playoff" class="block font-medium">Van a play off</label>
        <input id="playoff" name="playoff" type="number" min="0" inputmode="numeric" required
               value="{{ old('playoff', $valores['playoff']) }}" class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        <p class="text-xs text-gray-600 mt-1">Número par: se juegan por parejas, ida y vuelta.</p>
    </div>

    <div>
        <label for="eliminados" class="block font-medium">Quedan eliminados</label>
        <input id="eliminados" name="eliminados" type="number" min="0" inputmode="numeric" required
               value="{{ old('eliminados', $valores['eliminados']) }}" class="mt-1 w-full rounded-lg border border-gray-300 p-3">
    </div>

    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar cupos</button>
</form>

@if ($campeonato->cupos_directos !== null)
    <p class="text-sm text-gray-700">
        Guardado: {{ $campeonato->cupos_directos }} directos · {{ $campeonato->cupos_playoff }} a play off · {{ $campeonato->cupos_eliminados }} eliminados.
        Llegarían {{ $campeonato->cupos_directos + intdiv($campeonato->cupos_playoff, 2) }} equipos a la siguiente ronda.
    </p>
@endif
@endsection
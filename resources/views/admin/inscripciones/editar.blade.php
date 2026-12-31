@extends('layouts.admin')

@section('titulo', 'Inscripción de '.$equipo->nombre)

@section('admin')
<div>
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => 'inscripciones', 'estado' => $estado]) }}" class="text-sm text-green-800 underline">&larr; Tarjetas y cobros</a>
</div>

<div>
    <h1 class="text-2xl font-bold">{{ $equipo->nombre }}</h1>
    <p class="text-sm text-gray-700">Pago de la inscripción</p>
</div>

<div class="bg-white rounded-xl border border-gray-200 p-4 space-y-1">
    <p class="text-sm">Inscripción: <strong>${{ number_format($equipo->valor_inscripcion, 2) }}</strong></p>
    <p class="text-sm">Pagado: <strong>${{ number_format($equipo->valor_pagado, 2) }}</strong></p>
    <p class="text-sm">
        @if ($equipo->debe > 0)
            Debe: <strong>${{ number_format($equipo->debe, 2) }}</strong>
        @else
            <strong>Inscripción cancelada</strong>
        @endif
    </p>
</div>

@if ((float) $equipo->valor_inscripcion <= 0)
    <p class="rounded-lg bg-gray-100 p-3 text-sm text-gray-700">Este equipo no tiene costo de inscripción.</p>
@else
    <form method="POST" action="{{ route('admin.inscripciones.update', $equipo) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="estado" value="{{ $estado }}">

        <div>
            <label for="valor_pagado" class="block font-semibold">Total pagado hasta ahora ($)</label>
            <input type="number" step="0.01" min="0" max="{{ number_format($equipo->valor_inscripcion, 2, '.', '') }}"
                   inputmode="decimal" id="valor_pagado" name="valor_pagado"
                   value="{{ old('valor_pagado', number_format($equipo->valor_pagado, 2, '.', '')) }}"
                   class="mt-1 w-full rounded-lg border border-gray-400 px-3 py-3">
            @error('valor_pagado')
                <p class="mt-1 text-sm text-red-800" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex flex-col gap-2 sm:flex-row">
            <button type="submit" class="rounded-lg bg-green-800 px-5 py-3 font-semibold text-white">Guardar pago</button>
            <button type="submit" name="pagar_todo" value="1" class="rounded-lg border border-green-800 px-5 py-3 font-semibold text-green-800">
                Pagó todo (${{ number_format($equipo->valor_inscripcion, 2) }})
            </button>
        </div>
    </form>
@endif
@endsection
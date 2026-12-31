@extends('layouts.admin')

@section('titulo', 'Horario del partido')

@section('admin')
<div>
    <a href="{{ route('admin.fechas.show', $fecha) }}" class="text-sm text-green-800 underline">&larr; {{ $fecha->titulo }}</a>
</div>

<h1 class="text-2xl font-bold">Horario del partido</h1>

<div class="rounded-xl border border-gray-200 bg-white p-4">
    <p class="text-lg font-bold">{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</p>
    <p class="text-sm text-gray-600">{{ $fecha->titulo }} · Los equipos de este partido no se pueden cambiar.</p>
</div>

<form method="POST" action="{{ route('admin.partidos.update', $partido) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @csrf
    @method('PUT')

    <div class="grid grid-cols-2 gap-3">
        <div>
            <label for="dia" class="block text-sm font-medium">Día</label>
            <input id="dia" name="dia" type="date"
                   value="{{ old('dia', $partido->dia?->format('Y-m-d')) }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
            @error('dia') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="hora" class="block text-sm font-medium">Hora</label>
            <input id="hora" name="hora" type="time"
                   value="{{ old('hora', $partido->hora ? substr($partido->hora, 0, 5) : '') }}"
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
            @error('hora') <p class="mt-1 text-sm text-red-700">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex gap-3">
        <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar horario</button>
        <a href="{{ route('admin.fechas.show', $fecha) }}" class="rounded-lg border border-gray-400 px-5 py-3 font-semibold">Cancelar</a>
    </div>
</form>

@if ($partido->dia && $partido->hora)
    <form method="POST" action="{{ route('admin.partidos.horario.quitar', $partido) }}"
          onsubmit="return confirm('¿Quitar el horario de este partido?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Quitar horario</button>
    </form>
@endif
@endsection
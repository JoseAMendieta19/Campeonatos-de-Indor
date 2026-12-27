@extends('layouts.admin')

@section('titulo', 'Editar partido')

@section('admin')
<h1 class="text-2xl font-bold">Editar partido de la Fecha {{ $fecha->numero }}</h1>

<form method="POST" action="{{ route('admin.partidos.update', $partido) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.partidos._formulario')
</form>

<form method="POST" action="{{ route('admin.partidos.destroy', $partido) }}"
      onsubmit="return confirm('¿Quitar este partido de la fecha?')">
    @csrf
    @method('DELETE')
    <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Quitar partido</button>
</form>
@endsection
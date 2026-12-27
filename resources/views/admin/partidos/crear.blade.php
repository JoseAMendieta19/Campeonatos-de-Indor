@extends('layouts.admin')

@section('titulo', 'Agregar partido')

@section('admin')
<h1 class="text-2xl font-bold">Agregar partido a la Fecha {{ $fecha->numero }}</h1>

<form method="POST" action="{{ route('admin.partidos.store', $fecha) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @include('admin.partidos._formulario')
</form>
@endsection
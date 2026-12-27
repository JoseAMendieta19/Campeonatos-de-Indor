@extends('layouts.admin')

@section('titulo', $campeonato->nombre)

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.index') }}" class="text-sm text-green-800 underline">&larr; Todos los campeonatos</a>
    <h1 class="text-2xl font-bold mt-1">{{ $campeonato->nombre }}</h1>
    <p class="text-sm text-gray-600">Enlace público: /c/{{ $campeonato->slug }}</p>
</div>

<a href="{{ route('admin.equipos.index', $campeonato) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
    <h2 class="font-bold text-lg">Equipos</h2>
    <p class="text-gray-600">{{ $campeonato->equipos_count }} inscritos</p>
</a>
@endsection
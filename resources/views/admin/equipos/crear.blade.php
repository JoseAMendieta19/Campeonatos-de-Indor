@extends('layouts.admin')

@section('titulo', 'Inscribir equipo')

@section('admin')
<h1 class="text-2xl font-bold">Inscribir equipo en {{ $campeonato->nombre }}</h1>

<form method="POST" action="{{ route('admin.equipos.store', $campeonato) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @include('admin.equipos._formulario')
</form>
@endsection
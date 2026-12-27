@extends('layouts.admin')

@section('titulo', 'Inscribir jugador')

@section('admin')
<h1 class="text-2xl font-bold">Inscribir jugador en {{ $equipo->nombre }}</h1>

<form method="POST" action="{{ route('admin.jugadores.store', $equipo) }}" enctype="multipart/form-data"
      class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @include('admin.jugadores._formulario')
</form>
@endsection
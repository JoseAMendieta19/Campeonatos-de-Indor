@extends('layouts.admin')

@section('titulo', 'Editar jugador')

@section('admin')
<h1 class="text-2xl font-bold">Editar jugador</h1>

<form method="POST" action="{{ route('admin.jugadores.update', $jugador) }}" enctype="multipart/form-data"
      class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.jugadores._formulario')
</form>

<form method="POST" action="{{ route('admin.jugadores.destroy', $jugador) }}"
      onsubmit="return confirm('¿Borrar a este jugador? Esta acción no se puede deshacer.')">
    @csrf
    @method('DELETE')
    <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar jugador</button>
</form>
@endsection
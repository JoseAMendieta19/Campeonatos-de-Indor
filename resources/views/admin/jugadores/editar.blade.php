@extends('layouts.admin')

@section('titulo', 'Editar jugador')

@section('admin')
<h1 class="text-2xl font-bold">Editar jugador</h1>

<form method="POST" action="{{ route('admin.jugadores.update', $jugador) }}" enctype="multipart/form-data"
      class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.jugadores._formulario')
</form>

<section class="rounded-lg border border-red-300 p-4">
    <h2 class="font-semibold text-red-800">Borrar jugador</h2>

    @if ($motivoNoBorrar)
        <p class="mt-1 text-sm text-gray-700">{{ $motivoNoBorrar }}</p>
    @else
        <p class="mt-1 text-sm text-gray-700">Se borrará el jugador y su foto. No se puede deshacer.</p>
        <form method="POST" action="{{ route('admin.jugadores.destroy', $jugador) }}" class="mt-3"
              onsubmit="return confirm('¿Borrar a {{ e($jugador->nombre_completo) }}? Esta acción no se puede deshacer.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="whitespace-nowrap rounded-lg bg-red-700 px-5 py-3 font-semibold text-white">Borrar jugador</button>
        </form>
    @endif
</section>
@endsection
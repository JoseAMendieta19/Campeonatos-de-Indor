@extends('layouts.admin')

@section('titulo', 'Editar equipo')

@section('admin')
<h1 class="text-2xl font-bold">Editar equipo</h1>

<form method="POST" action="{{ route('admin.equipos.update', $equipo) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.equipos._formulario')
</form>

    <section class="mt-8 rounded-lg border border-red-300 p-4">
        <h2 class="font-semibold text-red-800">Eliminar equipo</h2>

        @if ($campeonato->estado !== 'primera_fase')
            <p class="mt-1 text-sm text-gray-700">La primera fase ya se cerró: no se pueden eliminar equipos.</p>
        @elseif ($campeonato->fases()->exists())
            <p class="mt-1 text-sm text-gray-700">
                Este equipo ya tiene partidos en el calendario. Para eliminarlo, primero elimina el calendario.
            </p>
        @else
            <p class="mt-1 text-sm text-gray-700">
                Se borrarán también sus jugadores, sus fotos y su escudo. No se puede deshacer.
            </p>
            <form method="POST" action="{{ route('admin.equipos.destroy', $equipo) }}" class="mt-3"
                  onsubmit="return confirm('¿Eliminar el equipo {{ e($equipo->nombre) }} y todos sus jugadores? Esta acción no se puede deshacer.');">
                @csrf
                @method('DELETE')
                <button type="submit" class="whitespace-nowrap rounded-lg bg-red-700 px-5 py-3 font-semibold text-white">Eliminar equipo</button>
            </form>
        @endif
    </section>

@endsection
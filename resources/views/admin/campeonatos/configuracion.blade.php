@extends('layouts.admin')

@section('titulo', 'Configuración')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; <span data-actualizar="nombre">{{ $campeonato->nombre }}</span></a>
</div>

<h1 class="text-2xl font-bold">Configuración del campeonato</h1>

<form method="POST" action="{{ route('admin.campeonatos.update', $campeonato) }}"
      data-edicion-controlada data-inicio="{{ $errors->any() ? 'edicion' : 'bloqueado' }}"
      class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.campeonatos._formulario', ['controlada' => true])
</form>

<section class="rounded-xl border border-red-700 bg-red-50 p-4 space-y-3">
    <h2 class="font-bold text-lg text-red-900">Zona de peligro</h2>
    <p class="text-sm text-gray-800">
        Eliminar el campeonato borra todo lo que tiene:
        <strong>{{ $resumen['equipos'] }}</strong> equipos,
        <strong>{{ $resumen['jugadores'] }}</strong> jugadores (con sus fotos),
        <strong>{{ $resumen['partidos'] }}</strong> partidos, y también resultados, tarjetas, cobros y llaves.
        El enlace público dejará de funcionar. Esta acción no se puede deshacer.
    </p>

    <form method="POST" action="{{ route('admin.campeonatos.destroy', $campeonato) }}"
          data-nombre="{{ $campeonato->nombre }}"
          onsubmit="var n = this.dataset.nombre;
                    if (!confirm('Aviso 1 de 2: ¿Eliminar el campeonato ' + n + ' con todos sus equipos, jugadores, partidos y resultados?')) { return false; }
                    if (!confirm('ÚLTIMO AVISO: esta acción NO se puede deshacer. ¿Eliminar definitivamente ' + n + '?')) { return false; }
                    this.confirmacion.value = 'si';
                    return true;">
        @csrf
        @method('DELETE')
        <input type="hidden" name="confirmacion" value="">
        <button type="submit" class="rounded-lg bg-red-700 text-white px-5 py-3 font-semibold">Eliminar campeonato</button>
    </form>
</section>

@include('admin.partials.edicion-controlada')
@endsection
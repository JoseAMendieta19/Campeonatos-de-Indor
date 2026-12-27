@extends('layouts.admin')

@section('titulo', 'Jugadores')

@section('admin')
<div>
    <a href="{{ route('admin.equipos.index', $equipo->campeonato) }}" class="text-sm text-green-800 underline">&larr; Equipos de {{ $equipo->campeonato->nombre }}</a>
</div>

<div class="flex items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">{{ $equipo->nombre }}</h1>
        <p class="text-sm text-gray-600">DT: {{ $equipo->dt_nombre }}</p>
    </div>
    <a href="{{ route('admin.jugadores.create', $equipo) }}" class="rounded-lg bg-orange-700 text-white px-4 py-3 font-semibold">Inscribir jugador</a>
</div>

<p class="text-sm text-gray-700">
    {{ $jugadores->count() }} jugadores ·
    @foreach (\App\Models\Jugador::CATEGORIAS as $clave => $nombre)
        {{ $nombre }}: {{ $porCategoria[$clave] ?? 0 }}@if (! $loop->last) · @endif
    @endforeach
</p>

@forelse ($jugadores as $jugador)
    <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center gap-3">
        @if ($jugador->foto)
            <img src="{{ $jugador->url_foto }}" alt="Foto de {{ $jugador->nombre_completo }}" class="h-14 w-14 rounded-full object-cover shrink-0">
        @else
            <span aria-hidden="true" class="h-14 w-14 rounded-full bg-green-100 text-green-900 font-bold flex items-center justify-center shrink-0">{{ $jugador->iniciales }}</span>
        @endif

        <div class="flex-1 min-w-0">
            <h2 class="font-bold truncate">{{ $jugador->nombre_completo }}</h2>
                        <p class="text-sm text-gray-600">
                {{ $jugador->edad }} años
                @if ($jugador->grupo_edad)
                    · {{ $jugador->grupo_edad }}
                @endif
            </p>
            <span class="inline-block mt-1 rounded-full border border-green-800 px-3 py-0.5 text-xs font-bold text-green-900">{{ $jugador->categoria_nombre }}</span>
        </div>

        <a href="{{ route('admin.jugadores.edit', $jugador) }}" class="rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold">Editar</a>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Este equipo aún no tiene jugadores. Pulsa "Inscribir jugador".
    </div>
@endforelse
@endsection
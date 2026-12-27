@extends('layouts.publico')

@section('titulo', $equipo->nombre)

@section('publico')
<div>
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}" class="text-sm text-green-800 underline">&larr; Todos los equipos</a>
</div>

<div>
    <h1 class="text-2xl font-bold">{{ $equipo->nombre }}</h1>
    <p class="text-sm text-gray-600">
        DT: {{ $equipo->dt_nombre }}
        @if ($equipo->dt_edad)
            ({{ $equipo->dt_edad }} años)
        @endif
    </p>
</div>

<p class="text-sm text-gray-700">
    {{ $jugadores->count() }} jugadores ·
    @foreach (\App\Models\Jugador::CATEGORIAS as $clave => $nombre)
        {{ $nombre }}: {{ $porCategoria[$clave] ?? 0 }}
        @if (! $loop->last)
            ·
        @endif
    @endforeach
</p>

@forelse ($jugadores as $jugador)
    <article class="bg-white rounded-xl border border-gray-200 p-3 flex items-center gap-3">
        @if ($jugador->foto)
            <img src="{{ $jugador->url_foto }}" alt="Foto de {{ $jugador->nombre_completo }}" class="h-16 w-16 rounded-full object-cover shrink-0">
        @else
            <span aria-hidden="true" class="h-16 w-16 rounded-full bg-green-100 text-green-900 font-bold flex items-center justify-center shrink-0">{{ $jugador->iniciales }}</span>
        @endif

        <div class="flex-1 min-w-0">
            <h2 class="font-bold">{{ $jugador->nombre_completo }}</h2>
            <p class="text-sm text-gray-600">
                @if ($jugador->edad)
                    {{ $jugador->edad }} años
                @endif
                @if ($jugador->grupo_edad)
                    · {{ $jugador->grupo_edad }}
                @endif
            </p>
        </div>

        <span class="rounded-full border border-green-800 px-3 py-1 text-xs font-bold text-green-900 shrink-0">{{ $jugador->categoria_nombre }}</span>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Este equipo todavía no tiene jugadores inscritos.
    </div>
@endforelse
@endsection
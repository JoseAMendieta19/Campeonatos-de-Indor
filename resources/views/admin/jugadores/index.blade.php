@extends('layouts.admin')

@section('titulo', 'Jugadores')

@section('admin')
<div>
    <a href="{{ route('admin.equipos.index', $equipo->campeonato) }}" class="text-sm text-green-800 underline">&larr; Equipos de {{ $equipo->campeonato->nombre }}</a>
</div>

@if (session('error'))
    <p class="rounded-lg bg-red-100 p-3 text-sm text-red-800" role="alert">{{ session('error') }}</p>
@endif

<div class="flex items-center justify-between gap-3">
    <div>
        <h1 class="text-2xl font-bold">{{ $equipo->nombre }}</h1>
        <p class="text-sm text-gray-600">DT: {{ $equipo->dt_nombre }}</p>
    </div>
    @if ($equipo->campeonato->estado === 'primera_fase')
        <a href="{{ route('admin.jugadores.create', $equipo) }}" class="whitespace-nowrap rounded-lg bg-orange-700 text-white px-4 py-3 font-semibold">Inscribir jugador</a>
    @endif
</div>

@if ($equipo->campeonato->estado !== 'primera_fase')
    <p class="rounded-lg bg-gray-100 p-3 text-sm text-gray-700">
        La primera fase ya se cerró: no se pueden inscribir ni borrar jugadores. Todavía puedes editarlos.
    </p>
@endif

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
            <img src="{{ $jugador->url_foto }}" alt="Foto de {{ $jugador->nombre_completo }}" class="h-14 w-14 rounded-full object-cover shrink-0">
        @else
            <span aria-hidden="true" class="h-14 w-14 rounded-full bg-green-100 text-green-900 font-bold flex items-center justify-center shrink-0">{{ $jugador->iniciales }}</span>
        @endif

        <div class="flex-1 min-w-0">
            <h2 class="font-bold truncate">
                @if ($jugador->numero_camiseta !== null)
                    <span class="text-gray-500">#{{ $jugador->numero_camiseta }}</span>
                @endif
                {{ $jugador->nombre_completo }}
            </h2>
            <p class="text-sm text-gray-600">
                {{ $jugador->edad }} años
                @if ($jugador->grupo_edad)
                    · {{ $jugador->grupo_edad }}
                @endif
                @if ($jugador->posicion)
                    · {{ $jugador->posicion_nombre }}
                @endif
            </p>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <span class="inline-block rounded-full border border-green-800 px-3 py-0.5 text-xs font-bold text-green-900">{{ $jugador->categoria_nombre }}</span>
                @if ($jugador->posicion)
                    <span class="inline-block rounded-full bg-gray-100 px-3 py-0.5 text-xs font-bold text-gray-800">{{ $jugador->posicion }}</span>
                @endif
                @if (! $jugador->posicion || $jugador->numero_camiseta === null)
                    <span class="text-xs font-semibold text-orange-700">Falta posición y número</span>
                @endif
            </div>
        </div>

        <a href="{{ route('admin.jugadores.edit', $jugador) }}" class="shrink-0 whitespace-nowrap rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold">Editar</a>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        @if ($equipo->campeonato->estado === 'primera_fase')
            Este equipo aún no tiene jugadores. Pulsa "Inscribir jugador".
        @else
            Este equipo no tiene jugadores inscritos.
        @endif
    </div>
@endforelse
@endsection
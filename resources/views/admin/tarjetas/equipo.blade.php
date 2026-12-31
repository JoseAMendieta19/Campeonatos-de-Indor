@extends('layouts.admin')

@section('titulo', 'Tarjetas de '.$equipo->nombre)

@section('admin')
<div>
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => 'tarjetas', 'estado' => $totalPendiente > 0 ? 'pendientes' : 'canceladas']) }}" class="text-sm text-green-800 underline">&larr; Tarjetas y cobros</a>
</div>

<div>
    <h1 class="text-2xl font-bold">{{ $equipo->nombre }}</h1>
    <p class="text-sm text-gray-700">Pendiente: <strong>${{ number_format($totalPendiente, 2) }}</strong></p>
</div>

<nav aria-label="Filtro" class="flex gap-2">
    <a href="{{ route('admin.tarjetas.equipo', ['equipo' => $equipo, 'estado' => 'pendientes']) }}"
       @if ($estado === 'pendientes') aria-current="true" @endif
       class="rounded-full border px-4 py-2 text-sm font-semibold {{ $estado === 'pendientes' ? 'border-orange-700 bg-orange-700 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Pendientes ({{ $cuenta['pendientes'] }})
    </a>
    <a href="{{ route('admin.tarjetas.equipo', ['equipo' => $equipo, 'estado' => 'pagadas']) }}"
       @if ($estado === 'pagadas') aria-current="true" @endif
       class="rounded-full border px-4 py-2 text-sm font-semibold {{ $estado === 'pagadas' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Pagadas ({{ $cuenta['pagadas'] }})
    </a>
</nav>

@if ($estado === 'pendientes' && $totalPendiente > 0)
    <form method="POST" action="{{ route('admin.tarjetas.pagar-todas', $equipo) }}"
          onsubmit="return confirm('¿Marcar todas las tarjetas de este equipo como pagadas?')">
        @csrf
        <button type="submit" class="rounded-lg bg-orange-700 text-white px-5 py-3 font-semibold">Marcar todas como pagadas</button>
    </form>
@endif

@forelse ($porJugador as $grupo)
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-bold text-lg">{{ $grupo['jugador']->nombre_completo }}</h2>
            <span class="text-sm font-semibold">{{ $grupo['pendiente'] > 0 ? 'Debe $'.number_format($grupo['pendiente'], 2) : 'Pagado' }}</span>
        </div>

        @foreach ($grupo['tarjetas'] as $tarjeta)
            <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-3">
                <div>
                    <p class="font-medium">{{ $tarjeta->tipo === 'roja' ? 'Roja' : 'Amarilla' }} · ${{ number_format($tarjeta->valor, 2) }} ·
                        <span class="font-bold">{{ $tarjeta->pagada ? 'Pagada' : 'Pendiente' }}</span>
                    </p>
                    <p class="text-sm text-gray-600">
                        vs {{ ($tarjeta->partido->local_id === $equipo->id ? $tarjeta->partido->visitante : $tarjeta->partido->local)->nombre }}
                        · {{ $tarjeta->partido->etiqueta_fecha }}
                    </p>
                    @if ($tarjeta->tipo === 'roja' && $tarjeta->partidos_suspension)
                        <p class="text-sm text-gray-600">Suspensión: {{ $tarjeta->partidos_suspension }} {{ $tarjeta->partidos_suspension === 1 ? 'partido' : 'partidos' }}</p>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.tarjetas.pago', $tarjeta) }}">
                    @csrf
                    <input type="hidden" name="estado" value="{{ $estado }}">
                    <button type="submit" class="rounded-lg px-4 py-3 font-semibold {{ $tarjeta->pagada ? 'border border-gray-500 text-gray-800' : 'bg-green-800 text-white' }}">
                        {{ $tarjeta->pagada ? 'Deshacer pago' : 'Marcar pagada' }}
                    </button>
                </form>
            </div>
        @endforeach
    </section>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        @if ($estado === 'pendientes')
            Ningún jugador de este equipo debe tarjetas.
        @else
            Todavía no hay jugadores con todas sus tarjetas pagadas.
        @endif
    </div>
@endforelse
@endsection
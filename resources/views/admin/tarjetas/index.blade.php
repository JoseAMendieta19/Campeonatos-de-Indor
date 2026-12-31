@extends('layouts.admin')

@section('titulo', 'Tarjetas y cobros')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>

<h1 class="text-2xl font-bold">Tarjetas y cobros</h1>

<nav aria-label="Secciones" class="flex gap-2">
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => 'tarjetas']) }}"
       @if ($seccion === 'tarjetas') aria-current="page" @endif
       class="flex-1 min-h-11 rounded-lg border px-2 py-2 text-center text-sm font-semibold {{ $seccion === 'tarjetas' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Tarjetas
        <span class="block text-xs font-normal">{{ $contadores['tarjetas'] }} {{ $contadores['tarjetas'] === 1 ? 'equipo debe' : 'equipos deben' }}</span>
    </a>
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => 'inscripciones']) }}"
       @if ($seccion === 'inscripciones') aria-current="page" @endif
       class="flex-1 min-h-11 rounded-lg border px-2 py-2 text-center text-sm font-semibold {{ $seccion === 'inscripciones' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Inscripciones
        <span class="block text-xs font-normal">{{ $contadores['inscripciones'] }} {{ $contadores['inscripciones'] === 1 ? 'equipo debe' : 'equipos deben' }}</span>
    </a>
</nav>

<div class="grid grid-cols-2 gap-3">
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-sm text-gray-600">Por cobrar (solo tú lo ves)</p>
        <p class="text-2xl font-bold">${{ number_format($porCobrar, 2) }}</p>
    </div>
    <div class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="text-sm text-gray-600">Ya cobrado</p>
        <p class="text-2xl font-bold">${{ number_format($cobrado, 2) }}</p>
    </div>
</div>

@if ($seccion === 'tarjetas')
    <p class="text-xs text-gray-600">
        Amarilla ${{ number_format($campeonato->precio_amarilla, 2) }} · Roja ${{ number_format($campeonato->precio_roja, 2) }}.
        Puedes cambiar estos valores en Editar campeonato; las tarjetas ya registradas conservan su valor.
    </p>
@endif

<nav aria-label="Filtro" class="flex gap-2">
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => $seccion, 'estado' => 'pendientes']) }}"
       @if ($estado === 'pendientes') aria-current="true" @endif
       class="rounded-full border px-4 py-2 text-sm font-semibold {{ $estado === 'pendientes' ? 'border-orange-700 bg-orange-700 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Pendientes ({{ $cuenta['pendientes'] }})
    </a>
    <a href="{{ route('admin.tarjetas.index', ['campeonato' => $campeonato, 'seccion' => $seccion, 'estado' => 'canceladas']) }}"
       @if ($estado === 'canceladas') aria-current="true" @endif
       class="rounded-full border px-4 py-2 text-sm font-semibold {{ $estado === 'canceladas' ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
        Canceladas ({{ $cuenta['canceladas'] }})
    </a>
</nav>

@forelse ($filas as $fila)
    @if ($seccion === 'tarjetas')
        <a href="{{ route('admin.tarjetas.equipo', ['equipo' => $fila['equipo'], 'estado' => $fila['pendientes'] > 0 ? 'pendientes' : 'pagadas']) }}" class="block bg-white rounded-xl border border-gray-200 p-4">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    @if ($fila['equipo']->url_escudo)
                        <img src="{{ $fila['equipo']->url_escudo }}" alt="" class="h-12 w-12 shrink-0 rounded-full bg-gray-100 object-cover">
                    @else
                        <div aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-gray-200 text-sm font-bold text-gray-700">{{ $fila['equipo']->iniciales }}</div>
                    @endif
                    <div class="min-w-0">
                        <h2 class="font-bold text-lg">{{ $fila['equipo']->nombre }}</h2>
                        <p class="text-sm text-gray-700">
                            @if ($fila['pendientes'] > 0)
                                {{ $fila['amarillas'] }} amarillas · {{ $fila['rojas'] }} rojas pendientes
                            @else
                                Al día · pagó ${{ number_format($fila['pagado'], 2) }}
                            @endif
                        </p>
                    </div>
                </div>
                <span class="text-xl font-bold {{ $fila['pendientes'] > 0 ? 'text-orange-800' : 'text-green-800' }}">
                    {{ $fila['pendientes'] > 0 ? '$'.number_format($fila['monto'], 2) : '✓' }}
                </span>
            </div>
        </a>
    @else
        <article class="bg-white rounded-xl border border-gray-200 p-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-center gap-3 min-w-0">
                @if ($fila['equipo']->url_escudo)
                    <img src="{{ $fila['equipo']->url_escudo }}" alt="" class="h-12 w-12 shrink-0 rounded-full bg-gray-100 object-cover">
                @else
                    <div aria-hidden="true" class="grid h-12 w-12 shrink-0 place-items-center rounded-full bg-gray-200 text-sm font-bold text-gray-700">{{ $fila['equipo']->iniciales }}</div>
                @endif
                <div class="min-w-0">
                    <h2 class="font-bold text-lg">{{ $fila['equipo']->nombre }}</h2>
                    <p class="text-sm text-gray-700">
                        Inscripción ${{ number_format($fila['costo'], 2) }} ·
                        @if ($fila['costo'] <= 0)
                            Sin costo
                        @elseif ($fila['debe'] <= 0)
                            <strong>Pagó</strong>
                        @elseif ($fila['pagado'] > 0)
                            Pagó ${{ number_format($fila['pagado'], 2) }} · <strong>Debe ${{ number_format($fila['debe'], 2) }}</strong>
                        @else
                            <strong>Debe ${{ number_format($fila['debe'], 2) }}</strong>
                        @endif
                    </p>
                </div>
            </div>
            <a href="{{ route('admin.inscripciones.edit', ['equipo' => $fila['equipo'], 'estado' => $estado]) }}" class="whitespace-nowrap rounded-lg border border-green-800 px-4 py-3 text-center font-semibold text-green-800">
            {{ $fila['debe'] > 0 ? 'Registrar pago' : 'Ver o editar pago' }}
            </a>
        </article>
    @endif
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        @if ($estado === 'pendientes')
            No hay equipos con pagos pendientes en esta sección.
        @else
            Todavía no hay equipos con todo cancelado en esta sección.
        @endif
    </div>
@endforelse
@endsection
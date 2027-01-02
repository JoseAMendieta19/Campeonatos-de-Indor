@extends('layouts.publico')

@section('titulo', $partido->local->nombre.' vs '.$partido->visitante->nombre)

@section('publico')
<div>
    @if (request('desde') === 'llaves')
        <a href="{{ route('publico.llaves', ['campeonato' => $campeonato->slug, 'ronda' => request('ronda')]) }}" class="text-sm text-green-800 underline">&larr; Llaves</a>
    @elseif ($partido->dia)
        <a href="{{ route('publico.partidos', [$campeonato->slug, $partido->dia->format('Y-m-d')]) }}" class="text-sm text-green-800 underline">&larr; Partidos</a>
    @else
        <a href="{{ route('publico.partidos', $campeonato->slug) }}" class="text-sm text-green-800 underline">&larr; Partidos</a>
    @endif
</div>

<article class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
    <p class="text-xs font-semibold text-gray-600 text-center">{{ $partido->etiqueta_fecha }}</p>

    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
        <div class="flex flex-col items-center gap-2 text-center">
            @include('publico._escudo', ['equipo' => $partido->local, 'clase' => 'h-16 w-16'])
            <span class="font-bold leading-tight">{{ $partido->local->nombre }}</span>
        </div>

        <span class="min-w-16 text-center text-3xl font-bold">
            @if ($jugado)
                {{ $partido->goles_local }} - {{ $partido->goles_visitante }}
            @else
                vs
            @endif
        </span>

        <div class="flex flex-col items-center gap-2 text-center">
            @include('publico._escudo', ['equipo' => $partido->visitante, 'clase' => 'h-16 w-16'])
            <span class="font-bold leading-tight">{{ $partido->visitante->nombre }}</span>
        </div>
    </div>

    @if ($partido->dia)
        <p class="text-sm text-center text-gray-700">
            {{ \Illuminate\Support\Str::ucfirst($partido->dia->locale('es')->isoFormat('dddd D [de] MMMM')) }}
            @if ($partido->hora)
                · {{ \Illuminate\Support\Carbon::parse($partido->hora)->format('g:i A') }}
            @endif
        </p>
    @endif

    @if (! $jugado)
        <p class="text-sm text-center font-semibold text-gray-700">Todavía no se juega.</p>
    @endif
</article>

@if ($llave && $resumen)
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-1">
        <h2 class="font-bold">Llave: {{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</h2>

        @if ($resumen['completo'])
            @if ($llave->fase->ida_vuelta)
                <p class="text-sm">Global: {{ $llave->equipoA->nombre }} <strong>{{ $resumen['a'] }}</strong> - <strong>{{ $resumen['b'] }}</strong> {{ $llave->equipoB->nombre }}</p>
            @endif

            @if ($llave->ganador)
                <p class="text-sm font-bold text-green-900">
                    Pasa: {{ $llave->ganador->nombre }}
                    @if ($llave->penales_a !== null)
                        (penales {{ $llave->penales_a }} - {{ $llave->penales_b }})
                    @endif
                </p>
            @endif
        @else
            <p class="text-sm text-gray-700">La llave se define cuando se jueguen todos sus partidos.</p>
        @endif
    </section>
@endif

@if ($noPresentacion)
    <section class="rounded-xl border border-red-700 bg-red-50 p-4">
        <p class="font-bold text-red-900">No se presentó: {{ $ausente->nombre }}</p>
        <p class="text-sm text-gray-800">El partido se dio por ganado 3-0 al rival.</p>
    </section>
@elseif ($jugado)
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <h2 class="border-b border-gray-200 bg-gray-50 px-4 py-3 text-xs font-bold uppercase tracking-wide text-gray-700">Goles</h2>

        <div class="grid grid-cols-2 divide-x divide-gray-200">
            @foreach ($lados as $lado)
                @php
                    $esLocal = $loop->first;
                    $ordFoto = $esLocal ? 'order-1' : 'order-3';
                    $ordIcono = $esLocal ? 'order-3' : 'order-1';
                    $alinear = $esLocal ? 'text-right' : 'text-left';
                @endphp

                <div class="min-w-0 divide-y divide-gray-100">
                    @foreach ($lado['goles'] as $gol)
                        <div class="flex items-center gap-2 p-3">
                            <span class="{{ $ordFoto }}">
                                @include('publico._foto_jugador', ['jugador' => $gol['jugador']])
                            </span>
                            <span class="order-2 min-w-0 flex-1 text-sm font-semibold leading-tight {{ $alinear }}">{{ $gol['jugador']->nombre_completo }}</span>
                            <span class="{{ $ordIcono }} shrink-0 text-base" role="img" aria-label="Gol">⚽</span>
                            @if ($gol['cantidad'] > 1)
                                <span class="{{ $ordIcono }} shrink-0 text-xs font-bold">x{{ $gol['cantidad'] }}</span>
                            @endif
                        </div>
                    @endforeach

                    @if ($lado['autogoles'] > 0)
                        <div class="flex items-center gap-2 p-3">
                            <span class="order-2 min-w-0 flex-1 text-sm text-gray-700 {{ $alinear }}">Autogol del rival</span>
                            <span class="{{ $ordIcono }} shrink-0 text-base" role="img" aria-label="Gol">⚽</span>
                            @if ($lado['autogoles'] > 1)
                                <span class="{{ $ordIcono }} shrink-0 text-xs font-bold">x{{ $lado['autogoles'] }}</span>
                            @endif
                        </div>
                    @endif

                    @if ($lado['goles']->isEmpty() && $lado['autogoles'] === 0)
                        <p class="p-3 text-sm text-gray-500 {{ $alinear }}">Sin goles</p>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <h2 class="border-b border-gray-200 bg-gray-50 px-4 py-3 text-xs font-bold uppercase tracking-wide text-gray-700">Tarjetas</h2>

        <div class="grid grid-cols-2 divide-x divide-gray-200">
            @foreach ($lados as $lado)
                @php
                    $esLocal = $loop->first;
                    $ordFoto = $esLocal ? 'order-1' : 'order-3';
                    $ordIcono = $esLocal ? 'order-3' : 'order-1';
                    $alinear = $esLocal ? 'text-right' : 'text-left';
                @endphp

                <div class="min-w-0 divide-y divide-gray-100">
                    @forelse ($lado['tarjetas'] as $t)
                        <div class="flex items-center gap-2 p-3">
                            <span class="{{ $ordFoto }}">
                                @include('publico._foto_jugador', ['jugador' => $t['jugador']])
                            </span>
                            <span class="order-2 min-w-0 flex-1 text-sm font-semibold leading-tight {{ $alinear }}">{{ $t['jugador']->nombre_completo }}</span>
                            <span class="{{ $ordIcono }} flex shrink-0 items-center gap-1">
                                @for ($i = 0; $i < $t['amarillas']; $i++)
                                    <span class="h-5 w-4 rounded-sm bg-yellow-400" role="img" aria-label="Tarjeta amarilla"></span>
                                @endfor
                                @if ($t['roja'])
                                    <span class="h-5 w-4 rounded-sm bg-red-600" role="img" aria-label="Tarjeta roja"></span>
                                @endif
                            </span>
                        </div>
                    @empty
                        <p class="p-3 text-sm text-gray-500 {{ $alinear }}">Sin tarjetas</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    </section>
@endif
@endsection
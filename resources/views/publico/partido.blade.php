@extends('layouts.publico')

@section('titulo', $partido->local->nombre.' vs '.$partido->visitante->nombre)

@section('publico')
<div>
    @if (request('desde') === 'llaves')
        <a href="{{ route('publico.llaves', $campeonato->slug) }}" class="text-sm text-green-800 underline">&larr; Llaves</a>
    @elseif ($partido->dia)
        <a href="{{ route('publico.partidos', [$campeonato->slug, $partido->dia->format('Y-m-d')]) }}" class="text-sm text-green-800 underline">&larr; Partidos</a>
    @else
        <a href="{{ route('publico.partidos', $campeonato->slug) }}" class="text-sm text-green-800 underline">&larr; Partidos</a>
    @endif
</div>

<article class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
    <p class="text-xs font-semibold text-gray-600 text-center">{{ $partido->etiqueta_fecha }}</p>

    <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
        <span class="font-bold text-right">{{ $partido->local->nombre }}</span>
        <span class="min-w-16 text-center text-3xl font-bold">
            @if ($jugado)
                {{ $partido->goles_local }} - {{ $partido->goles_visitante }}
            @else
                vs
            @endif
        </span>
        <span class="font-bold">{{ $partido->visitante->nombre }}</span>
    </div>

    @if ($partido->dia)
        <p class="text-sm text-center text-gray-700">
            {{ \Illuminate\Support\Str::ucfirst($partido->dia->locale('es')->isoFormat('dddd D [de] MMMM')) }}
            @if ($partido->hora)
                · {{ substr($partido->hora, 0, 5) }}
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
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
        <h2 class="font-bold text-lg">Goles</h2>

        @foreach ($lados as $lado)
            <div>
                <h3 class="font-semibold">{{ $lado['equipo']->nombre }}</h3>

                @if ($lado['goles']->isEmpty() && $lado['autogoles'] === 0)
                    <p class="text-sm text-gray-600">Sin goles.</p>
                @else
                    <ul class="text-sm list-disc pl-5">
                        @foreach ($lado['goles'] as $gol)
                            <li>
                                {{ $gol['jugador']->nombre_completo }}
                                @if ($gol['cantidad'] > 1)
                                    (x{{ $gol['cantidad'] }})
                                @endif
                            </li>
                        @endforeach
                        @if ($lado['autogoles'] > 0)
                            <li>
                                Autogol del rival
                                @if ($lado['autogoles'] > 1)
                                    (x{{ $lado['autogoles'] }})
                                @endif
                            </li>
                        @endif
                    </ul>
                @endif
            </div>
        @endforeach
    </section>

    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
        <h2 class="font-bold text-lg">Tarjetas</h2>

        @foreach ($lados as $lado)
            <div>
                <h3 class="font-semibold">{{ $lado['equipo']->nombre }}</h3>

                @if ($lado['tarjetas']->isEmpty())
                    <p class="text-sm text-gray-600">Sin tarjetas.</p>
                @else
                    <ul class="text-sm list-disc pl-5">
                        @foreach ($lado['tarjetas'] as $t)
                            <li>
                                {{ $t['jugador']->nombre_completo }}:
                                @if ($t['amarillas'] > 0)
                                    {{ $t['amarillas'] === 1 ? 'amarilla' : $t['amarillas'].' amarillas' }}
                                @endif
                                @if ($t['amarillas'] > 0 && $t['roja'])
                                    y
                                @endif
                                @if ($t['roja'])
                                    roja
                                @endif
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach
    </section>
@endif
@endsection
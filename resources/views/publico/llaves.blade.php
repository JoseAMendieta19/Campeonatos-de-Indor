@extends('layouts.publico')

@section('titulo', 'Llaves')

@section('publico')
<h1 class="text-2xl font-bold">Llaves</h1>

@if (! $disponible)
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-700">
        Las llaves se conocerán cuando termine la primera fase.
    </div>
@else
    @if ($campeon)
        <div class="rounded-xl border border-green-700 bg-green-50 p-4">
            <p class="text-sm text-green-900">Campeón</p>
            <p class="text-2xl font-bold text-green-900">{{ $campeon->nombre }}</p>
            @if ($terceroGanador)
                <p class="text-sm mt-1">Tercer puesto: <strong>{{ $terceroGanador->nombre }}</strong></p>
            @endif
        </div>
    @endif

    @if ($bloques->isEmpty())
        @if ($directos->isEmpty() && $playoff->isEmpty())
            <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-700">
                Las llaves se publicarán cuando se haga el sorteo.
            </div>
        @else
            <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
                <h2 class="font-bold text-lg">Pasan directo</h2>
                <ul class="text-sm list-disc pl-5">
                    @foreach ($directos as $equipo)
                        <li>{{ $equipo->nombre }}</li>
                    @endforeach
                </ul>
            </section>

            @if ($playoff->isNotEmpty())
                <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
                    <h2 class="font-bold text-lg">Van a play off</h2>
                    <ul class="text-sm list-disc pl-5">
                        @foreach ($playoff as $equipo)
                            <li>{{ $equipo->nombre }}</li>
                        @endforeach
                    </ul>
                    <p class="text-sm text-gray-700">Las llaves se publicarán cuando se haga el sorteo.</p>
                </section>
            @endif
        @endif
    @else
        <div class="relative flex gap-2 overflow-x-auto pb-1">
            @foreach ($bloques as $b)
                <a href="{{ route('publico.llaves', ['campeonato' => $campeonato->slug, 'ronda' => $b['fase']->id]) }}"
                   @if ($b['fase']->id === $actual['fase']->id) aria-current="page" @endif
                   class="shrink-0 min-h-11 flex items-center rounded-full border border-green-800 px-4 text-sm font-semibold {{ $b['fase']->id === $actual['fase']->id ? 'bg-green-800 text-white' : 'bg-white text-green-900' }}">
                    {{ $b['fase']->nombre }}
                </a>
            @endforeach
        </div>

        <section class="space-y-3">
            <h2 class="font-bold text-lg">{{ $actual['fase']->nombre }}</h2>

            @foreach ($actual['llaves'] as $llave)
                @php
                    $r = $actual['resumenes'][$llave->id];
                @endphp

                <div class="bg-white rounded-xl border border-gray-200 p-4 space-y-2">
                    <p class="font-bold">{{ $llave->equipoA->nombre }} vs {{ $llave->equipoB->nombre }}</p>

                    @foreach ($llave->partidos->sortBy(fn ($p) => $p->fecha->numero) as $partido)
                        @php
                            $visible = $partido->publicado && $partido->dia;
                        @endphp

                        @if ($visible)
                            <a href="{{ route('publico.partido', ['campeonato' => $campeonato->slug, 'partido' => $partido->id, 'desde' => 'llaves', 'ronda' => $actual['fase']->id]) }}" class="block rounded-lg border border-gray-200 p-3">
                        @else
                            <div class="rounded-lg border border-gray-200 p-3">
                        @endif
                            <p class="text-xs text-gray-600">
                                {{ $partido->fecha->etiqueta }}
                                @if ($visible)
                                    · {{ $partido->dia->locale('es')->isoFormat('ddd D MMM') }}
                                    @if ($partido->hora)
                                        {{ \Illuminate\Support\Carbon::parse($partido->hora)->format('g:i A') }}
                                    @endif
                                @else
                                    · por programar
                                @endif
                            </p>
                                                        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-2">
                                <div class="flex items-center justify-end gap-2">
                                    <span class="text-sm font-semibold text-right leading-tight">{{ $partido->local->nombre }}</span>
                                    @include('publico._escudo', ['equipo' => $partido->local, 'clase' => 'h-7 w-7'])
                                </div>

                                <span class="min-w-12 text-center font-bold">
                                    @if ($partido->yaSeJugo())
                                        {{ $partido->goles_local }} - {{ $partido->goles_visitante }}
                                    @else
                                        vs
                                    @endif
                                </span>

                                <div class="flex items-center gap-2">
                                    @include('publico._escudo', ['equipo' => $partido->visitante, 'clase' => 'h-7 w-7'])
                                    <span class="text-sm font-semibold leading-tight">{{ $partido->visitante->nombre }}</span>
                                </div>
                            </div>
                        @if ($visible)
                            </a>
                        @else
                            </div>
                        @endif
                    @endforeach

                    @if ($r['completo'])
                        @if ($actual['fase']->ida_vuelta)
                            <p class="text-sm">Global: {{ $llave->equipoA->nombre }} <strong>{{ $r['a'] }}</strong> - <strong>{{ $r['b'] }}</strong> {{ $llave->equipoB->nombre }}</p>
                        @endif

                        @if ($llave->ganador)
                            <p class="text-sm font-bold text-green-900">
                                Pasa: {{ $llave->ganador->nombre }}
                                @if ($llave->penales_a !== null)
                                    (penales {{ $llave->penales_a }} - {{ $llave->penales_b }})
                                @endif
                            </p>
                        @endif
                    @endif
                </div>
            @endforeach
        </section>

        <script>
        (function () {
            var activo = document.querySelector('main a.shrink-0[aria-current="page"]');
            if (!activo) { return; }
            var fila = activo.parentElement;
            fila.scrollLeft = activo.offsetLeft - (fila.clientWidth - activo.offsetWidth) / 2;
        })();
        </script>
    @endif
@endif
@endsection
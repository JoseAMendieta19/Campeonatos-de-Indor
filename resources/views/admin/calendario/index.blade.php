@extends('layouts.admin')

@section('titulo', 'Calendario')

@section('admin')
<div class="space-y-5">

    {{-- Regresar al campeonato --}}
    <div>
        <a href="{{ route('admin.campeonatos.show', $campeonato) }}"
           class="text-sm text-green-800 hover:text-green-950">
            ← {{ $campeonato->nombre }}
        </a>
    </div>

    @include('admin.partials.pestanas', ['grupo' => 'calendario'])

    {{-- Título --}}
    <h1 class="text-2xl font-bold text-gray-900">
        Calendario
    </h1>

    {{-- Etapas --}}
    @if (count($etapas) > 1)
        <nav aria-label="Etapas del campeonato"
             class="flex items-center gap-6 border-b border-gray-200">

            @foreach ($etapas as $clave => $nombre)
                <a href="{{ route('admin.calendario.index', [$campeonato, 'etapa' => $clave]) }}"
                   @if ($clave === $etapa) aria-current="page" @endif
                   class="border-b-2 px-1 pb-3 text-sm font-semibold transition
                   {{ $clave === $etapa
                       ? 'border-green-800 text-green-800'
                       : 'border-transparent text-gray-500 hover:text-gray-800' }}">
                    {{ $nombre }}
                </a>
            @endforeach

        </nav>
    @endif

    {{-- Primera fase --}}
    @if ($etapa === 'primera')

        @if (! $fase)

            <div class="space-y-4">

                <p class="text-base text-gray-700">
                    Hay <strong>{{ $equipos->count() }}</strong> equipos inscritos.
                </p>

                <p class="text-base leading-relaxed text-gray-600">
                    Al generar el calendario, el sistema arma el todos contra todos
                    (una vuelta) con los equipos mezclados al azar.
                    Genera el calendario cuando ya estén inscritos todos los equipos.
                </p>

                <form method="POST" action="{{ route('admin.calendario.generar', $campeonato) }}">
                    @csrf
                    <button type="submit"
                            class="rounded-lg bg-green-800 px-5 py-3 text-base font-semibold text-white hover:bg-green-900 transition">
                        Generar calendario
                    </button>
                </form>

            </div>

        @else

            @php
                $fechasPrimera = $grupos->first()['fechas'];
            @endphp

            {{-- Resumen --}}
            <div class="flex flex-wrap items-center gap-2 text-base text-gray-600">

                <span>{{ $fechasPrimera->count() }} fechas</span>

                <span class="text-gray-300">·</span>

                <span>{{ $fechasPrimera->sum(fn ($f) => $f->partidos->count()) }} partidos</span>

                <span class="text-gray-300">·</span>

                @if (count($faltan) === 0)
                    <span class="font-medium text-green-800">
                        ✓ Calendario completo
                    </span>
                @else
                    <span class="font-medium text-orange-700">
                        {{ count($faltan) }} cruces pendientes
                    </span>
                @endif

            </div>

            {{-- Cruces pendientes --}}
            @if (count($faltan) !== 0)

                <div class="text-base text-orange-800">
                    <p class="font-semibold">Faltan los siguientes cruces:</p>

                    <ul class="mt-2 list-disc space-y-1 pl-5">
                        @foreach ($faltan as $cruce)
                            <li>{{ $cruce }}</li>
                        @endforeach
                    </ul>
                </div>

            @endif

        @endif

    @else

        {{-- Información de etapas eliminatorias --}}
        <div class="flex flex-wrap items-center justify-between gap-3">

            <p class="max-w-xl text-base leading-relaxed text-gray-600">
                Programas los horarios igual que en la primera fase.
                Los cruces salen de las llaves.
            </p>

            <a href="{{ route('admin.eliminatorias.show', $campeonato) }}"
               class="shrink-0 text-base font-medium text-green-800 hover:text-green-950">
                Ver llaves →
            </a>

        </div>

    @endif

    {{-- Fechas --}}
    @foreach ($grupos as $grupo)

        @if ($grupo['titulo'])
            <h2 class="pt-2 text-xl font-bold text-gray-900">
                {{ $grupo['titulo'] }}
            </h2>
        @endif

        @php
            $llavesPorId = collect($grupo['llaves'] ?? [])->keyBy(fn ($item) => $item['llave']->id);
        @endphp

        <div class="space-y-3">

            @foreach ($grupo['fechas'] as $fecha)

                @php
                    $estado = $estados[$fecha->id];

                    $clasesEstado = match ($estado['clave']) {
                        'completada' => 'text-green-800',
                        'en_juego' => 'text-orange-700',
                        'programada' => 'text-sky-700',
                        default => 'text-gray-500',
                    };

                    $titulo = $fecha->fase->tipo === 'liga'
                        ? 'Fecha '.$fecha->numero
                        : ($fecha->etiqueta ?: 'Fecha '.$fecha->numero);

                    $itemFinal = $grupo['titulo'] === 'Final' ? ($grupo['llaves'] ?? collect())->first() : null;
                    $campeon = $itemFinal ? $itemFinal['llave']->ganador : null;
                @endphp

                <details class="group rounded-xl border border-gray-200 bg-white px-4 transition-colors hover:border-gray-300"
                         {{ $abierta === $fecha->id ? 'open' : '' }}>

                    {{-- Encabezado --}}
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 py-5 [&::-webkit-details-marker]:hidden">

                        <span class="flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1">

                            <svg aria-hidden="true"
                                 viewBox="0 0 20 20"
                                 fill="currentColor"
                                 class="h-4 w-4 shrink-0 text-gray-400 transition-transform group-open:rotate-90">
                                <path d="M7 4l6 6-6 6V4z" />
                            </svg>

                            <span class="text-lg font-semibold text-gray-900">
                                {{ $titulo }}
                            </span>

                            <span class="text-sm font-medium {{ $clasesEstado }}">
                                @if ($estado['completa'])
                                    ✓
                                @endif
                                {{ $estado['texto'] }}
                            </span>

                            @if ($campeon)
                                <span class="text-sm font-bold text-green-900">Campeón: {{ $campeon->nombre }}</span>
                            @endif

                        </span>

                        <a href="{{ route('admin.fechas.show', $fecha) }}"
                           class="shrink-0 rounded-lg bg-green-800 px-4 py-3 text-sm font-semibold text-white hover:bg-green-900 transition">
                            Abrir
                        </a>

                    </summary>

                    {{-- Partidos --}}
                    <div class="space-y-3 border-t border-gray-100 pb-5 pl-7 pt-4">

                        <ul class="space-y-3">

                            @foreach ($fecha->partidos as $partido)

                                <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">

                                    <span class="min-w-0 text-base text-gray-700">
                                        {{ $partido->local?->nombre }}
                                        <span class="mx-1 text-gray-400">vs</span>
                                        {{ $partido->visitante?->nombre }}

                                        @if ($partido->equipo_ausente_id)
                                            <span class="text-sm text-orange-700">
                                                (no se presentó
                                                {{ $partido->equipo_ausente_id === $partido->local_id
                                                    ? $partido->local?->nombre
                                                    : $partido->visitante?->nombre }})
                                            </span>
                                        @endif
                                    </span>

                                    @if ($partido->yaSeJugo())

                                        <span class="shrink-0 text-sm font-semibold text-green-800">
                                            {{ $partido->goles_local ?? '-' }}-{{ $partido->goles_visitante ?? '-' }}
                                        </span>

                                    @elseif ($partido->dia && $partido->hora)

                                        <span class="shrink-0 text-sm text-gray-500">
                                            {{ $partido->dia->locale('es')->isoFormat('ddd D/MM') }}
                                            · {{ substr($partido->hora, 0, 5) }}
                                        </span>

                                    @else

                                        <span class="shrink-0 text-sm text-gray-400">
                                            Sin programar
                                        </span>

                                    @endif

                                    {{-- Global y quién pasa (solo en el partido que decide la llave) --}}
                                    @php
                                        $item = $partido->llave_id ? ($llavesPorId[$partido->llave_id] ?? null) : null;
                                    @endphp

                                    @if ($item)
                                        @php
                                            $llave = $item['llave'];
                                            $r = $item['r'];
                                            $idaVuelta = $llave->fase->ida_vuelta;
                                            $decide = ! $idaVuelta || $fecha->numero === 2;
                                        @endphp

                                        @if ($decide && $r['completo'])
                                            <span class="w-full text-sm text-gray-500">
                                                @if ($idaVuelta)
                                                    Global: {{ $llave->equipoA->nombre }}
                                                    <strong class="text-gray-800">{{ $r['a'] }} - {{ $r['b'] }}</strong>
                                                    {{ $llave->equipoB->nombre }}
                                                    ·
                                                @endif

                                                @if ($llave->ganador)
                                                    <span class="font-semibold text-green-800">
                                                        {{ $grupo['titulo'] === 'Final' ? 'Campeón' : ($grupo['titulo'] === 'Tercer puesto' ? 'Tercer lugar' : 'Pasa') }}:
                                                        {{ $llave->ganador->nombre }}
                                                        @if ($llave->penales_a !== null)
                                                            (penales {{ $llave->penales_a }}-{{ $llave->penales_b }})
                                                        @endif
                                                    </span>
                                                @else
                                                    <span class="font-semibold text-orange-700">Empatado: faltan los penales</span>
                                                    <a href="{{ route('admin.eliminatorias.show', $campeonato) }}" class="font-medium text-orange-700 underline">Registrarlos</a>
                                                @endif
                                            </span>
                                        @endif
                                    @endif

                                </li>

                            @endforeach

                        </ul>

                        @if (! empty($descansan[$fecha->id] ?? ''))
                            <p class="border-t border-gray-100 pt-3 text-sm text-gray-500">
                                Descansa:
                                <span class="font-medium text-gray-700">
                                    {{ $descansan[$fecha->id] }}
                                </span>
                            </p>
                        @endif

                    </div>

                </details>

            @endforeach

        </div>

    @endforeach

    {{-- Reiniciar calendario --}}
    @if ($etapa === 'primera' && $fase)

        <div class="border-t border-gray-200 pt-5">

            @if ($campeonato->estado === 'primera_fase')

                <form method="POST"
                      action="{{ route('admin.calendario.reiniciar', $campeonato) }}"
                      onsubmit="return confirm('¿Borrar todo el calendario y empezar de nuevo?')">

                    @csrf
                    @method('DELETE')

                    <button type="submit"
                            class="rounded-lg border border-red-300 px-4 py-3 text-base font-medium text-red-700 transition hover:bg-red-50">
                        Borrar calendario y generarlo de nuevo
                    </button>

                </form>

            @else

                <p class="text-base text-gray-500">
                    La primera fase ya se cerró: el calendario no se puede borrar.
                </p>

            @endif

        </div>

    @endif

</div>
@endsection
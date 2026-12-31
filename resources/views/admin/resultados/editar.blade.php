@extends('layouts.admin')

@section('titulo', 'Resultado')

@section('admin')
@php
    $guardado = $partido->goles_local !== null;
    $localEsA = $llave && $partido->local_id === $llave->equipo_a_id;

    // Escudos de los equipos (con fallback a iniciales si no tienen imagen).
    $escudoLocal = $partido->local->escudo_url ?? ($partido->local->escudo ? asset('storage/'.$partido->local->escudo) : null);
    $escudoVisita = $partido->visitante->escudo_url ?? ($partido->visitante->escudo ? asset('storage/'.$partido->visitante->escudo) : null);

    $inicialesLocal = collect(explode(' ', trim($partido->local->nombre)))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');
    $inicialesVisita = collect(explode(' ', trim($partido->visitante->nombre)))
        ->filter()->take(2)->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))->implode('');

    // Base del global en vivo: lo que ya dejó el otro partido de la llave.
    $globalBase = null;
    $etiquetaGlobal = '';

    if ($llave) {
        if ($llave->fase->ida_vuelta) {
            $otros = $llave->partidos->where('id', '!=', $partido->id);

            if ($otros->isNotEmpty() && $otros->every(fn ($p) => $p->yaSeJugo())) {
                $baseA = 0;
                $baseB = 0;

                foreach ($otros as $otro) {
                    if ($otro->local_id === $llave->equipo_a_id) {
                        $baseA += (int) $otro->goles_local;
                        $baseB += (int) $otro->goles_visitante;
                    } else {
                        $baseA += (int) $otro->goles_visitante;
                        $baseB += (int) $otro->goles_local;
                    }
                }

                $globalBase = ['a' => $baseA, 'b' => $baseB];
                $etiquetaGlobal = 'Global';
            }
        } else {
            $globalBase = ['a' => 0, 'b' => 0];
        }
    }
@endphp

<div class="mx-auto max-w-4xl space-y-5 pb-24">
    <div class="flex flex-wrap items-center justify-between gap-2">
        @if ($origen === 'dias')
            <a href="{{ route('admin.dias.index', [$partido->fecha->fase->campeonato, 'seccion' => request('seccion')]) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-green-800">&larr; Publicar</a>
        @else
            <a href="{{ route('admin.fechas.show', $partido->fecha) }}" class="inline-flex items-center gap-1.5 text-sm font-medium text-slate-600 transition hover:text-green-800">&larr; {{ $partido->etiqueta_fecha }}</a>
        @endif
    </div>

    <div class="space-y-1">
        <h1 class="text-2xl font-bold tracking-tight text-slate-900">Resultado del partido</h1>
        <p class="text-sm text-slate-500">
            {{ $partido->etiqueta_fecha }} ·
            {{ ($partido->dia && $partido->hora) ? $partido->dia->locale('es')->isoFormat('dddd D [de] MMMM').' · '.substr($partido->hora, 0, 5) : 'Sin programar' }}
        </p>
    </div>

    {{-- Marcador fijo (estilo avatar circular como en Equipos) --}}
    <div id="marcador" class="sticky top-0 z-20 -mx-4 bg-green-950 px-4 py-3.5 text-white shadow-sm ring-1 ring-white/10 sm:mx-0 sm:rounded-2xl">
        <div class="grid grid-cols-[1fr_auto_1fr] items-center gap-3 sm:gap-4">
            <div class="flex min-w-0 items-center justify-end gap-2.5">
                <p class="truncate text-right text-sm font-semibold text-green-50 sm:text-base">{{ $partido->local->nombre }}</p>
                @if ($escudoLocal)
                    <img src="{{ $escudoLocal }}" alt="Escudo de {{ $partido->local->nombre }}"
                         class="h-10 w-10 shrink-0 rounded-full bg-white/10 object-cover ring-1 ring-white/25 sm:h-11 sm:w-11">
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs font-bold text-green-100 ring-1 ring-white/25 sm:h-11 sm:w-11">
                        {{ $inicialesLocal ?: '?' }}
                    </span>
                @endif
            </div>

            <p class="flex items-center gap-2.5 rounded-xl bg-white/10 px-3.5 py-1 text-2xl font-extrabold tabular-nums sm:text-3xl" aria-label="Marcador">
                <span id="m-local">{{ $partido->goles_local ?? 0 }}</span>
                <span class="text-green-300/80">-</span>
                <span id="m-visita">{{ $partido->goles_visitante ?? 0 }}</span>
            </p>

            <div class="flex min-w-0 items-center justify-start gap-2.5">
                @if ($escudoVisita)
                    <img src="{{ $escudoVisita }}" alt="Escudo de {{ $partido->visitante->nombre }}"
                         class="h-10 w-10 shrink-0 rounded-full bg-white/10 object-cover ring-1 ring-white/25 sm:h-11 sm:w-11">
                @else
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/10 text-xs font-bold text-green-100 ring-1 ring-white/25 sm:h-11 sm:w-11">
                        {{ $inicialesVisita ?: '?' }}
                    </span>
                @endif
                <p class="truncate text-left text-sm font-semibold text-green-50 sm:text-base">{{ $partido->visitante->nombre }}</p>
            </div>
        </div>

        @if ($globalBase && $partido->estado !== 'no_presentacion')
            <p id="m-global" aria-live="polite" class="mt-1.5 text-center text-xs font-medium text-green-200 sm:text-sm"
               data-etiqueta="{{ $etiquetaGlobal }}"
               data-base-a="{{ $globalBase['a'] }}" data-base-b="{{ $globalBase['b'] }}"
               data-local-es-a="{{ $localEsA ? '1' : '0' }}"
               data-nombre-a="{{ $llave->equipoA->nombre }}" data-nombre-b="{{ $llave->equipoB->nombre }}"></p>
        @endif

        <p id="m-estado" data-guardado="{{ $guardado ? '1' : '0' }}" data-cambio="0"
           class="mt-1 text-center text-[11px] font-medium text-green-300/90 data-[cambio=1]:font-semibold data-[cambio=1]:text-amber-300">
            {{ $guardado ? 'Resultado guardado' : 'Sin resultado todavía' }}
        </p>
    </div>

    @if ($partido->estado === 'no_presentacion')
    @php
        $ausente = $partido->equipo_ausente_id === $partido->local_id ? $partido->local : $partido->visitante;
        $presente = $partido->equipo_ausente_id === $partido->local_id ? $partido->visitante : $partido->local;
        $bloquePresente = collect($bloques)->first(fn ($b) => $b['equipo']->id === $presente->id);
        $jugadoresPresente = $bloquePresente ? $bloquePresente['jugadores'] : collect();
        $idGoleador = $golesPorJugador->keys()->first();
        $goleador = $idGoleador ? $jugadoresPresente->firstWhere('id', $idGoleador) : null;
        $sePuedeReasignar = $golesPorJugador->isEmpty() || ($golesPorJugador->count() === 1 && $golesPorJugador->first() === 3);
    @endphp

    <div class="rounded-lg border border-red-700 bg-red-100 p-4 space-y-3">
        <p class="font-bold text-red-800">No se presentó: {{ $ausente->nombre }}</p>
        <p class="text-sm">Partido 3-0 para el rival. {{ $ausente->nombre }} lleva {{ $ausente->no_presentaciones }} {{ $ausente->no_presentaciones === 1 ? 'ausencia' : 'ausencias' }}.</p>

        @if ($goleador)
            <p class="text-sm">Los 3 goles se asignaron a <strong>{{ $goleador->nombre_completo }}</strong> ({{ $presente->nombre }}).</p>
        @elseif ($jugadoresPresente->isNotEmpty())
            <p class="text-sm font-semibold">Sin jugador asignado: elige quién se lleva los 3 goles.</p>
        @else
            <p class="text-sm">{{ $presente->nombre }} no tiene jugadores inscritos, así que no hay goleador.</p>
        @endif

        @if ($sePuedeReasignar && $jugadoresPresente->isNotEmpty())
            <form method="POST" action="{{ route('admin.no-presentacion.update', $partido) }}" class="flex flex-wrap items-end gap-2">
                @csrf
                @method('PUT')
                <input type="hidden" name="volver" value="{{ $origen }}">
                <input type="hidden" name="seccion" value="{{ request('seccion') }}">

                <label class="text-sm">
                    <span class="block font-medium">{{ $goleador ? 'Cambiar goleador' : 'Jugador que se lleva los 3 goles' }}</span>
                    <select name="jugador_id" required class="mt-1 h-11 rounded-lg border border-gray-300 bg-white px-2">
                        <option value="">Elegir jugador</option>
                        @foreach ($jugadoresPresente as $jugadorOpcion)
                            <option value="{{ $jugadorOpcion->id }}" @selected((int) old('jugador_id', $idGoleador) === $jugadorOpcion->id)>
                                {{ $jugadorOpcion->numero_camiseta !== null ? '#'.$jugadorOpcion->numero_camiseta.' ' : '' }}{{ $jugadorOpcion->nombre_completo }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="h-11 rounded-lg bg-green-800 px-4 font-semibold text-white">Guardar goleador</button>
            </form>
        @endif

        @if ($ausente->eliminado)
            <p class="text-sm font-semibold">Este equipo está ELIMINADO del campeonato.</p>
        @else
            <form method="POST" action="{{ route('admin.no-presentacion.destroy', $partido) }}"
                  onsubmit="return confirm('¿Deshacer la no presentación de {{ $ausente->nombre }}? También se quitan los 3 goles asignados.')">
                @csrf
                @method('DELETE')
                <input type="hidden" name="volver" value="{{ $origen }}">
                <input type="hidden" name="seccion" value="{{ request('seccion') }}">
                <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-4 py-3 font-semibold">Deshacer no presentación</button>
            </form>
        @endif
    </div>

@elseif ($partido->goles_local === null && ! $partido->llave_id)
    <details class="rounded-xl border border-gray-300 bg-white" {{ $errors->has('equipo_ausente_id') || $errors->has('jugador_id') ? 'open' : '' }}>
        <summary class="cursor-pointer p-4 font-bold">¿Alguno no se presentó?</summary>

        <form id="form-no-presentacion" method="POST" action="{{ route('admin.no-presentacion.store', $partido) }}"
              class="space-y-4 border-t border-gray-100 p-4">
            @csrf
            <input type="hidden" name="volver" value="{{ $origen }}">
            <input type="hidden" name="seccion" value="{{ request('seccion') }}">

            <fieldset class="space-y-2">
                <legend class="text-sm font-medium">¿Qué equipo no se presentó?</legend>

                @foreach ([$partido->local, $partido->visitante] as $k => $equipoAusente)
                    <label class="flex items-center gap-3 rounded-lg border border-gray-300 p-3">
                        <input type="radio" name="equipo_ausente_id" value="{{ $equipoAusente->id }}" required
                               data-lado="{{ $k }}"
                               data-aviso="{{ $equipoAusente->no_presentaciones >= 1 ? 'ATENCIÓN: es la 2.ª ausencia de '.$equipoAusente->nombre.'. Quedará ELIMINADO y todos sus partidos pasarán a 3-0 en contra. ¿Continuar?' : 'Marcar que '.$equipoAusente->nombre.' no se presentó. El partido quedará 3-0 para el rival. ¿Continuar?' }}"
                               @checked((int) old('equipo_ausente_id') === $equipoAusente->id)
                               class="h-5 w-5">
                        <span>{{ $equipoAusente->nombre }}</span>
                    </label>
                @endforeach
            </fieldset>

            @foreach ([0, 1] as $k)
                @php
                    $bloquePresente = $bloques[$k === 0 ? 1 : 0];
                    $candidatos = $bloquePresente['jugadores'];
                @endphp

                <div data-goleadores="{{ $k }}" hidden class="space-y-1">
                    @if ($candidatos->isNotEmpty())
                        <label for="goleador-{{ $k }}" class="block text-sm font-medium">
                            Jugador de {{ $bloquePresente['equipo']->nombre }} que se lleva los 3 goles
                        </label>
                        <select id="goleador-{{ $k }}" name="jugador_id" disabled
                                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2">
                            <option value="">Elegir jugador</option>
                            @foreach ($candidatos as $candidato)
                                <option value="{{ $candidato->id }}" @selected((int) old('jugador_id') === $candidato->id)>
                                    {{ $candidato->numero_camiseta !== null ? '#'.$candidato->numero_camiseta.' ' : '' }}{{ $candidato->nombre_completo }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <p class="text-sm text-gray-600">{{ $bloquePresente['equipo']->nombre }} no tiene jugadores inscritos: el partido quedará 3-0 sin goleador.</p>
                    @endif
                </div>
            @endforeach

            <button type="submit" class="rounded-lg border border-red-700 px-4 py-3 font-semibold text-red-700">Marcar no presentación</button>
        </form>

        <script>
        (function () {
            var form = document.getElementById('form-no-presentacion');
            if (!form) { return; }

            var radios = Array.prototype.slice.call(form.querySelectorAll('input[name=equipo_ausente_id]'));
            var bloques = Array.prototype.slice.call(form.querySelectorAll('[data-goleadores]'));

            function elegido() {
                return radios.filter(function (r) { return r.checked; })[0];
            }

            function mostrar() {
                var radio = elegido();

                bloques.forEach(function (bloque) {
                    var activo = !!radio && bloque.dataset.goleadores === radio.dataset.lado;
                    var select = bloque.querySelector('select');

                    bloque.hidden = !activo;

                    if (select) {
                        select.disabled = !activo;
                        select.required = activo;
                    }
                });
            }

            radios.forEach(function (radio) { radio.addEventListener('change', mostrar); });

            form.addEventListener('submit', function (e) {
                var radio = elegido();

                if (radio && !confirm(radio.dataset.aviso)) {
                    e.preventDefault();
                }
            });

            mostrar();
        })();
        </script>
    </details>
@endif
    @if ($llave)
        @include('admin.resultados._llave')
    @endif

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-800">
            <ul class="list-disc space-y-1 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($partido->estado !== 'no_presentacion')
    <form id="form-resultado" method="POST" action="{{ route('admin.resultados.update', $partido) }}" class="space-y-4">
        @csrf
        @method('PUT')
        <input type="hidden" name="volver" value="{{ $origen }}">
        <input type="hidden" name="seccion" value="{{ request('seccion') }}">

        {{-- Pestañas de equipos --}}
        <div role="tablist" aria-label="Equipos del partido" class="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1.5">
            @foreach ($bloques as $i => $bloque)
                <button type="button" role="tab" id="tab-{{ $i }}" data-tab="{{ $i }}"
                        aria-controls="panel-{{ $i }}"
                        aria-selected="{{ $i === 0 ? 'true' : 'false' }}"
                        data-activo="{{ $i === 0 ? 'true' : 'false' }}"
                        tabindex="{{ $i === 0 ? '0' : '-1' }}"
                        class="group flex items-center justify-center rounded-xl px-3.5 py-2.5 text-center text-slate-700 transition data-[activo=true]:bg-white data-[activo=true]:text-slate-900 data-[activo=true]:shadow-sm">
                    <span class="truncate text-sm font-bold">{{ $bloque['equipo']->nombre }}</span>
                    <span data-tab-score aria-label="Goles a favor" class="sr-only">0</span>
                </button>
            @endforeach
        </div>

        {{-- Paneles --}}
        @foreach ($bloques as $i => $bloque)
            <section id="panel-{{ $i }}" role="tabpanel" aria-labelledby="tab-{{ $i }}"
                     data-panel data-indice="{{ $i }}" data-lado="{{ $i === 0 ? 'local' : 'visitante' }}"
                     class="overflow-hidden rounded-2xl border border-slate-200 bg-white" {{ $i === 0 ? '' : 'hidden' }}>

                {{-- Encabezado de columnas (escritorio) --}}
                <div class="hidden grid-cols-[minmax(0,1.4fr)_repeat(2,minmax(0,1fr))_9.5rem] items-center gap-3 border-b border-slate-200 bg-slate-50 px-4 py-2.5 text-[11px] font-semibold uppercase tracking-wider text-slate-500 md:grid">
                    <span>Jugadores</span>
                    <span class="text-center">Goles</span>
                    <span class="text-center">Amarillas</span>
                    <span>Roja</span>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($bloque['jugadores'] as $jugador)
                        @php
                            $golesJugador = (int) old('goles.'.$jugador->id, $golesPorJugador[$jugador->id] ?? 0);
                            $amarillasJugador = (int) old('amarillas.'.$jugador->id, $amarillas[$jugador->id] ?? 0);
                            $rojaJugador = (string) old('roja.'.$jugador->id, $rojas->get($jugador->id)?->partidos_suspension);
                            $estadoFila = $rojaJugador !== '' ? 'roja' : ($amarillasJugador > 0 ? 'amarilla' : '');
                            $fotoJugador = $jugador->foto_url ?? ($jugador->foto ? asset('storage/'.$jugador->foto) : null);
                            $iniciales = collect(explode(' ', trim($jugador->nombre_completo)))
                                ->filter()
                                ->take(2)
                                ->map(fn ($p) => mb_strtoupper(mb_substr($p, 0, 1)))
                                ->implode('');
                        @endphp

                        <div data-fila data-estado="{{ $estadoFila }}"
                             class="grid grid-cols-1 gap-3 px-4 py-3.5 transition md:grid-cols-[minmax(0,1.4fr)_repeat(2,minmax(0,1fr))_9.5rem] md:items-center data-[estado=amarilla]:bg-amber-50/60 data-[estado=roja]:bg-red-50/60">

                            <div class="flex min-w-0 items-center gap-3">
                                @if ($fotoJugador)
                                    <img src="{{ $fotoJugador }}" alt="{{ $jugador->nombre_completo }}"
                                         class="h-10 w-10 shrink-0 rounded-full border border-slate-200 bg-slate-100 object-cover">
                                @else
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-slate-100 text-xs font-bold text-slate-600">
                                        {{ $iniciales ?: '?' }}
                                    </span>
                                @endif

                                <p class="min-w-0 truncate text-sm font-semibold text-slate-900">
                                    @if ($jugador->numero_camiseta !== null)
                                        <span class="mr-1 font-mono text-xs font-medium text-slate-400">#{{ $jugador->numero_camiseta }}</span>
                                    @endif
                                    {{ $jugador->nombre_completo }}
                                </p>
                            </div>

                            <div class="flex items-center justify-between gap-2 md:justify-center [&_button]:border-slate-200 [&_button]:bg-slate-50 [&_button]:text-slate-700 [&_button:hover]:bg-slate-100 [&_button[data-mas]]:border-green-200 [&_button[data-mas]]:bg-green-50 [&_button[data-mas]]:text-green-800 [&_button[data-mas]:hover]:bg-green-100">
                                <span class="text-xs font-medium text-slate-500 md:hidden">Goles</span>
                                @include('admin.resultados._contador', [
                                    'id' => 'gol-'.$jugador->id,
                                    'nombre' => 'goles['.$jugador->id.']',
                                    'valor' => $golesJugador,
                                    'max' => 20,
                                    'tipo' => 'gol',
                                    'etiqueta' => '',
                                    'accion' => 'gol',
                                    'quien' => $jugador->nombre_completo,
                                ])
                            </div>

                            <div class="flex items-center justify-between gap-2 md:justify-center [&_button]:border-slate-200 [&_button]:bg-slate-50 [&_button]:text-slate-700 [&_button:hover]:bg-slate-100 [&_button[data-mas]]:border-green-200 [&_button[data-mas]]:bg-green-50 [&_button[data-mas]]:text-green-800 [&_button[data-mas]:hover]:bg-green-100">
                                <span class="text-xs font-medium text-slate-500 md:hidden">Amarillas</span>
                                @include('admin.resultados._contador', [
                                    'id' => 'am-'.$jugador->id,
                                    'nombre' => 'amarillas['.$jugador->id.']',
                                    'valor' => $amarillasJugador,
                                    'max' => 3,
                                    'tipo' => 'amarilla',
                                    'etiqueta' => '',
                                    'accion' => 'amarilla',
                                    'quien' => $jugador->nombre_completo,
                                ])
                            </div>

                            <div class="flex items-center justify-between gap-2 md:block">
                                <label for="ro-{{ $jugador->id }}" class="text-xs font-medium text-slate-500 md:sr-only">Roja</label>
                                <select id="ro-{{ $jugador->id }}" name="roja[{{ $jugador->id }}]" data-tipo="roja"
                                        class="h-9 w-36 rounded-lg border border-slate-200 bg-white px-2.5 text-xs font-medium text-slate-800 focus:border-green-700 focus:outline-none md:w-full">
                                    <option value="">No</option>
                                    <option value="1" @selected($rojaJugador === '1')>1 partido</option>
                                    <option value="2" @selected($rojaJugador === '2')>2 partidos</option>
                                </select>
                            </div>
                        </div>
                    @empty
                        <p class="p-5 text-sm text-slate-500">Este equipo no tiene jugadores inscritos.</p>
                    @endforelse
                </div>

                {{-- Autogoles del rival --}}
                <div class="grid grid-cols-1 gap-3 border-t border-slate-200 bg-slate-50/80 px-4 py-3.5 md:grid-cols-[minmax(0,1.4fr)_repeat(2,minmax(0,1fr))_9.5rem] md:items-center">
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-slate-800">Autogoles del rival</p>
                        <p class="text-xs text-slate-500">Suman al marcador de {{ $bloque['equipo']->nombre }}</p>
                    </div>

                    <div class="flex items-center justify-between gap-2 md:justify-center [&_button]:border-slate-200 [&_button]:bg-white [&_button]:text-slate-700 [&_button:hover]:bg-slate-100 [&_button[data-mas]]:border-green-200 [&_button[data-mas]]:bg-green-50 [&_button[data-mas]]:text-green-800">
                        <span class="text-xs font-medium text-slate-500 md:hidden">Autogoles</span>
                        @include('admin.resultados._contador', [
                            'id' => $bloque['campo'],
                            'nombre' => $bloque['campo'],
                            'valor' => (int) old($bloque['campo'], $bloque['autogoles']),
                            'max' => 10,
                            'tipo' => 'autogol',
                            'etiqueta' => '',
                            'accion' => 'autogol',
                            'quien' => $bloque['equipo']->nombre,
                        ])
                    </div>

                    <div class="hidden md:block"></div>
                    <div class="hidden md:block"></div>
                </div>
            </section>
        @endforeach

        {{-- Barra de acciones --}}
        <div class="sticky bottom-0 z-10 -mx-4 flex items-center justify-between gap-3 border-t border-slate-200 bg-white/95 px-4 py-3 backdrop-blur sm:mx-0 sm:rounded-2xl sm:border">
            <button type="submit" id="btn-guardar"
                    class="flex-1 rounded-xl bg-green-800 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-900 disabled:opacity-60">
                Guardar resultado
            </button>

            @if ($guardado)
                <button type="submit" form="form-borrar"
                        onclick="return confirm('¿Borrar el resultado de este partido? También se borran sus tarjetas pendientes.')"
                        class="whitespace-nowrap rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-medium text-red-700 transition hover:border-red-200 hover:bg-red-50">
                    Borrar resultado
                </button>
            @endif
        </div>
    </form>

    @if ($guardado)
        <form id="form-borrar" method="POST" action="{{ route('admin.resultados.destroy', $partido) }}" class="hidden">
            @csrf
            @method('DELETE')
            <input type="hidden" name="volver" value="{{ $origen }}">
            <input type="hidden" name="seccion" value="{{ request('seccion') }}">
        </form>
    @endif

    <script>
    (function () {
        var form = document.getElementById('form-resultado');
        if (!form) { return; }

        var todos = function (selector, raiz) { return Array.prototype.slice.call((raiz || document).querySelectorAll(selector)); };

        var marcadorLocal = document.getElementById('m-local');
        var marcadorVisita = document.getElementById('m-visita');
        var global = document.getElementById('m-global');
        var estado = document.getElementById('m-estado');
        var guardar = document.getElementById('btn-guardar');
        var estabaGuardado = estado.dataset.guardado === '1';
        var tabs = todos('[data-tab]');

        function foto() {
            return JSON.stringify(
                todos('input[name], select[name]', form)
                    .filter(function (e) { return e.type !== 'hidden'; })
                    .map(function (e) { return [e.name, e.value]; })
            );
        }

        var inicial = foto();

        function limitar(input) {
            var min = parseInt(input.min || '0', 10);
            var max = parseInt(input.max || '99', 10);
            var valor = parseInt(input.value, 10);

            if (isNaN(valor)) { valor = min; }

            input.value = Math.min(max, Math.max(min, valor));
        }

        function actualizar() {
            todos('input[type=number]', form).forEach(limitar);

            // Marcador de cada equipo: goles de sus jugadores + autogoles del rival.
            var total = { local: 0, visitante: 0 };

            todos('[data-panel]').forEach(function (panel) {
                var suma = 0;

                todos('input[data-tipo=gol], input[data-tipo=autogol]', panel).forEach(function (input) {
                    suma += parseInt(input.value, 10) || 0;
                });

                total[panel.dataset.lado] = suma;

                var etiqueta = document.querySelector('[data-tab="' + panel.dataset.indice + '"] [data-tab-score]');
                if (etiqueta) { etiqueta.textContent = suma; }
            });

            marcadorLocal.textContent = total.local;
            marcadorVisita.textContent = total.visitante;

            // Global en vivo (solo partidos de llave).
            if (global) {
                var d = global.dataset;
                var localEsA = d.localEsA === '1';
                var ga = parseInt(d.baseA, 10) + (localEsA ? total.local : total.visitante);
                var gb = parseInt(d.baseB, 10) + (localEsA ? total.visitante : total.local);
                var fin = ga > gb ? 'pasa ' + d.nombreA : (gb > ga ? 'pasa ' + d.nombreB : 'empatado: se define por penales');

                global.textContent = d.etiqueta
                    ? d.etiqueta + ': ' + d.nombreA + ' ' + ga + ' - ' + gb + ' ' + d.nombreB + ' · ' + fin
                    : fin.charAt(0).toUpperCase() + fin.slice(1);
            }

            // Botones -/+ en sus límites.
            todos('[data-contador]', form).forEach(function (contador) {
                var input = contador.querySelector('input');
                var valor = parseInt(input.value, 10) || 0;

                contador.querySelector('[data-menos]').disabled = valor <= parseInt(input.min || '0', 10);
                contador.querySelector('[data-mas]').disabled = valor >= parseInt(input.max || '99', 10);
            });

            // Color de cada fila según tarjetas.
            todos('[data-fila]', form).forEach(function (fila) {
                var amarillas = parseInt(fila.querySelector('input[data-tipo=amarilla]').value, 10) || 0;
                var roja = fila.querySelector('select[data-tipo=roja]').value;

                fila.dataset.estado = roja !== '' ? 'roja' : (amarillas > 0 ? 'amarilla' : '');
            });

            // Cambios sin guardar.
            var hayCambios = foto() !== inicial;
            estado.dataset.cambio = hayCambios ? '1' : '0';
            estado.textContent = hayCambios ? 'Cambios sin guardar' : (estabaGuardado ? 'Resultado guardado' : 'Sin resultado todavía');
        }

        function seleccionar(indice, enfocar) {
            tabs.forEach(function (tab) {
                var activa = tab.dataset.tab === String(indice);
                tab.dataset.activo = activa ? 'true' : 'false';
                tab.setAttribute('aria-selected', activa ? 'true' : 'false');
                tab.tabIndex = activa ? 0 : -1;

                if (activa && enfocar) { tab.focus(); }
            });

            todos('[data-panel]').forEach(function (panel) {
                panel.hidden = panel.dataset.indice !== String(indice);
            });
        }

        tabs.forEach(function (tab, posicion) {
            tab.addEventListener('click', function () { seleccionar(tab.dataset.tab, false); });

            tab.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowRight' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    seleccionar(tabs[(posicion + 1) % tabs.length].dataset.tab, true);
                }
            });
        });

        form.addEventListener('click', function (e) {
            var boton = e.target.closest('[data-menos], [data-mas]');
            if (!boton) { return; }

            var input = boton.closest('[data-contador]').querySelector('input');
            input.value = (parseInt(input.value, 10) || 0) + (boton.hasAttribute('data-mas') ? 1 : -1);
            actualizar();
        });

        form.addEventListener('input', actualizar);
        form.addEventListener('change', actualizar);

        form.addEventListener('submit', function () {
            todos('input[type=number]', form).forEach(limitar);
            guardar.disabled = true;
            guardar.textContent = 'Guardando…';
        });

        window.addEventListener('pageshow', function () {
            guardar.disabled = false;
            guardar.textContent = 'Guardar resultado';
        });

        actualizar();
    })();
    </script>
    @endif
</div>
@endsection
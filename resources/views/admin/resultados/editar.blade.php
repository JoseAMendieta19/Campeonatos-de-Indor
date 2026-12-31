@extends('layouts.admin')

@section('titulo', 'Resultado')

@section('admin')
<div>
    @if ($origen === 'dias')
        <a href="{{ route('admin.dias.index', [$partido->fecha->fase->campeonato, 'seccion' => request('seccion')]) }}" class="text-sm text-green-800 underline">&larr; Publicar</a>
    @else
        <a href="{{ route('admin.fechas.show', $partido->fecha) }}" class="text-sm text-green-800 underline">&larr; {{ $partido->etiqueta_fecha }}</a>
    @endif
</div>

<div>
    <h1 class="text-2xl font-bold">{{ $partido->local->nombre }} vs {{ $partido->visitante->nombre }}</h1>
    <p class="text-sm text-gray-700">
        {{ ($partido->dia && $partido->hora) ? $partido->dia->locale('es')->isoFormat('dddd D [de] MMMM').' · '.substr($partido->hora, 0, 5) : 'Sin programar' }}
    </p>
    @if ($partido->goles_local !== null)
        <p class="mt-1 font-bold">Resultado guardado: {{ $partido->goles_local }} - {{ $partido->goles_visitante }}</p>
    @endif
</div>

@if ($partido->estado === 'no_presentacion')
    @php
        $ausente = $partido->equipo_ausente_id === $partido->local_id ? $partido->local : $partido->visitante;
    @endphp
    <div class="rounded-lg border border-red-700 bg-red-100 p-4 space-y-3">
        <p class="font-bold text-red-800">No se presentó: {{ $ausente->nombre }}</p>
        <p class="text-sm">Partido 3-0 para el rival. {{ $ausente->nombre }} lleva {{ $ausente->no_presentaciones }} {{ $ausente->no_presentaciones === 1 ? 'ausencia' : 'ausencias' }}.</p>
        @if ($ausente->eliminado)
            <p class="text-sm font-semibold">Este equipo está ELIMINADO del campeonato.</p>
        @else
            <form method="POST" action="{{ route('admin.no-presentacion.destroy', $partido) }}"
                  onsubmit="return confirm('¿Deshacer la no presentación de {{ $ausente->nombre }}?')">
                @csrf
                @method('DELETE')
                <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-4 py-3 font-semibold">Deshacer no presentación</button>
            </form>
        @endif
    </div>
@elseif ($partido->goles_local === null && ! $partido->llave_id)
    <div class="rounded-lg border border-gray-300 bg-white p-4 space-y-3">
        <p class="font-bold">¿Alguno no se presentó?</p>
        <div class="flex flex-wrap gap-3">
            @foreach ([$partido->local, $partido->visitante] as $equipoAusente)
                <form method="POST" action="{{ route('admin.no-presentacion.store', $partido) }}"
                      onsubmit="return confirm('{{ $equipoAusente->no_presentaciones >= 1 ? 'ATENCIÓN: es la 2.ª ausencia de '.$equipoAusente->nombre.'. Quedará ELIMINADO y todos sus partidos pasarán a 3-0 en contra. ¿Continuar?' : 'Marcar que '.$equipoAusente->nombre.' no se presentó. El partido quedará 3-0 para el rival. ¿Continuar?' }}')">
                    @csrf
                    <input type="hidden" name="equipo_ausente_id" value="{{ $equipoAusente->id }}">
                    <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-4 py-3 font-semibold">No se presentó {{ $equipoAusente->nombre }}</button>
                </form>
            @endforeach
        </div>
    </div>
@endif
@if ($partido->llave_id)
    <p class="text-sm rounded-lg border border-blue-300 bg-blue-50 p-3">
        Partido de una llave de eliminación. Los penales de desempate no se anotan aquí: se registran en "Sorteo del play off" cuando el global queda empatado.
    </p>
@endif

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 text-sm">
        <ul class="list-disc pl-5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

@if ($partido->estado !== 'no_presentacion')
<form method="POST" action="{{ route('admin.resultados.update', $partido) }}" class="space-y-4">
    @csrf
    @method('PUT')
    <input type="hidden" name="volver" value="{{ $origen }}">
    <input type="hidden" name="seccion" value="{{ request('seccion') }}">

    @foreach ($bloques as $bloque)
        <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
            <h2 class="font-bold text-lg">{{ $bloque['equipo']->nombre }}</h2>
            <p class="text-sm text-gray-600">Goles y tarjetas de cada jugador</p>

            @forelse ($bloque['jugadores'] as $jugador)
                <div class="space-y-2 border-b border-gray-100 pb-3 last:border-0">
                    <div class="flex items-center justify-between gap-3">
                        <label for="gol-{{ $jugador->id }}" class="flex-1 min-w-0">
                            <span class="font-medium">{{ $jugador->nombre_completo }}</span>
                            <span class="block text-xs text-gray-600">{{ $jugador->categoria_nombre }} · goles</span>
                        </label>
                        <input id="gol-{{ $jugador->id }}" name="goles[{{ $jugador->id }}]" type="number" min="0" max="20" inputmode="numeric"
                               value="{{ old('goles.'.$jugador->id, $golesPorJugador[$jugador->id] ?? 0) }}"
                               class="w-20 rounded-lg border border-gray-300 p-3 text-center">
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-sm">
                        <label for="am-{{ $jugador->id }}" class="flex items-center gap-2">
                            Amarillas
                            <input id="am-{{ $jugador->id }}" name="amarillas[{{ $jugador->id }}]" type="number" min="0" max="3" inputmode="numeric"
                                   value="{{ old('amarillas.'.$jugador->id, $amarillas[$jugador->id] ?? 0) }}"
                                   class="w-16 rounded-lg border border-gray-300 p-3 text-center">
                        </label>
                        <label for="ro-{{ $jugador->id }}" class="flex items-center gap-2">
                            Roja
                            <select id="ro-{{ $jugador->id }}" name="roja[{{ $jugador->id }}]" class="rounded-lg border border-gray-300 bg-white p-3">
                                <option value="">No</option>
                                <option value="1" @selected((string) old('roja.'.$jugador->id, $rojas->get($jugador->id)?->partidos_suspension) === '1')>1 partido</option>
                                <option value="2" @selected((string) old('roja.'.$jugador->id, $rojas->get($jugador->id)?->partidos_suspension) === '2')>2 partidos</option>
                            </select>
                        </label>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-600">Este equipo no tiene jugadores inscritos.</p>
            @endforelse

            <div class="flex items-center justify-between gap-3 border-t border-gray-200 pt-3">
                <label for="{{ $bloque['campo'] }}" class="flex-1 text-sm">
                    <span class="font-medium">Autogoles del rival</span>
                    <span class="block text-xs text-gray-600">Suman al marcador de {{ $bloque['equipo']->nombre }}</span>
                </label>
                <input id="{{ $bloque['campo'] }}" name="{{ $bloque['campo'] }}" type="number" min="0" max="10" inputmode="numeric"
                       value="{{ old($bloque['campo'], $bloque['autogoles']) }}"
                       class="w-20 rounded-lg border border-gray-300 p-3 text-center">
            </div>
        </section>
    @endforeach

    <button type="submit" class="rounded-lg bg-green-800 text-white px-5 py-3 font-semibold">Guardar resultado</button>
</form>
@endif


@if ($partido->goles_local !== null)
    <form method="POST" action="{{ route('admin.resultados.destroy', $partido) }}"
          onsubmit="return confirm('¿Borrar el resultado de este partido? También se borran sus tarjetas pendientes.')">
        @csrf
        @method('DELETE')
        <input type="hidden" name="volver" value="{{ $origen }}">
            <input type="hidden" name="seccion" value="{{ request('seccion') }}">
        <button type="submit" class="rounded-lg border border-red-700 text-red-700 px-5 py-3 font-semibold">Borrar resultado</button>
    </form>
@endif
@endsection
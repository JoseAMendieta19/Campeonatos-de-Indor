@extends('layouts.admin')

@section('titulo', 'Cerrar primera fase')

@section('admin')
<div>
    <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="text-sm text-green-800 underline">&larr; {{ $campeonato->nombre }}</a>
</div>
@include('admin.partials.pestanas', ['grupo' => 'fase_final'])

<h1 class="text-2xl font-bold">Cerrar la primera fase</h1>

@if ($campeonato->estado === 'primera_fase')
    <section class="bg-white rounded-xl border border-gray-200 p-4 space-y-3">
        <h2 class="font-bold text-lg">Revisión</h2>

        @foreach ($revision['items'] as $item)
            <div class="flex items-start gap-3 border-t border-gray-100 pt-3 first:border-0 first:pt-0">
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-bold {{ $item['ok'] ? 'bg-green-100 text-green-900' : 'bg-red-100 text-red-900' }}">
                    {{ $item['ok'] ? 'Listo' : 'Falta' }}
                </span>
                <div>
                    <p class="font-medium">{{ $item['texto'] }}</p>
                    <p class="text-sm text-gray-700">{{ $item['detalle'] }}</p>
                </div>
            </div>
        @endforeach

        <p class="text-sm text-gray-700">
            Cupos: <a href="{{ route('admin.cupos.edit', $campeonato) }}" class="text-green-800 underline">definir cupos</a> ·
            Desempates: <a href="{{ route('admin.tabla.index', $campeonato) }}" class="text-green-800 underline">ver tabla</a>
        </p>

        <form method="POST" action="{{ route('admin.cierre.store', $campeonato) }}"
              onsubmit="return confirm('¿Cerrar la primera fase? Ya no se podrán cambiar resultados, no presentaciones ni cupos (puedes reabrirla antes del sorteo).')">
            @csrf
            <button type="submit" @disabled($revision['problemas'] > 0)
                    class="rounded-lg px-5 py-3 font-semibold {{ $revision['problemas'] > 0 ? 'bg-gray-300 text-gray-600 cursor-not-allowed' : 'bg-green-800 text-white' }}">
                Cerrar primera fase
            </button>
        </form>
        @if ($revision['problemas'] > 0)
            <p class="text-sm text-gray-700">El botón se activa cuando todo esté en "Listo".</p>
        @endif
    </section>
@elseif ($campeonato->estado === 'primera_fase_cerrada')
    <section class="bg-green-50 rounded-xl border border-green-700 p-4 space-y-3">
        <p class="font-bold text-green-900">Primera fase cerrada</p>
        <p class="text-sm">La clasificación quedó definida y el sorteo del play off está habilitado (se arma en el siguiente paso).</p>
        <form method="POST" action="{{ route('admin.cierre.destroy', $campeonato) }}"
              onsubmit="return confirm('¿Reabrir la primera fase? Podrás cambiar resultados otra vez.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="rounded-lg border border-gray-600 text-gray-800 px-5 py-3 font-semibold">Reabrir primera fase</button>
        </form>
    </section>
@else
    <section class="bg-white rounded-xl border border-gray-200 p-4">
        <p class="font-medium">La primera fase terminó y el campeonato ya avanzó a otra fase. Ya no se puede reabrir.</p>
    </section>
@endif

<section class="space-y-2">
    <h2 class="font-bold text-lg">Clasificación</h2>
    @include('partials.tabla', ['filas' => $filas, 'admin' => true])
</section>
@endsection
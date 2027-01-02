@extends('layouts.publico')

@section('titulo', $equipo->nombre)

@section('publico')
<div>
    <a href="{{ route('publico.equipos', $campeonato->slug) }}" class="text-sm text-green-800 underline">&larr; Todos los equipos</a>
</div>

@php
    $inicialesDt = \Illuminate\Support\Str::of($equipo->dt_nombre)
        ->explode(' ')
        ->filter()
        ->take(2)
        ->map(fn ($palabra) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($palabra, 0, 1)))
        ->implode('');

        $edadDt = $equipo->dt_edad;
    $grupoDt = $edadDt >= 50 ? 'Cincuentón' : ($edadDt >= 40 ? 'Cuarentón' : null);

    $coloresCategoria = [
        'azul' => 'bg-blue-100 text-blue-900 ring-blue-500',
        'z' => 'bg-purple-100 text-purple-900 ring-purple-500',
        'regular' => 'bg-orange-100 text-orange-900 ring-orange-500',
        'bueno' => 'bg-green-100 text-green-900 ring-green-600',
    ];

    $colorDe = fn ($nombre) => $coloresCategoria[\Illuminate\Support\Str::lower(\Illuminate\Support\Str::ascii($nombre))]
        ?? 'bg-gray-100 text-gray-800 ring-gray-400';
@endphp

<section class="bg-white rounded-xl border border-gray-200 p-5">
    <div class="flex flex-col items-center gap-3 text-center">
        @include('publico._escudo', ['equipo' => $equipo, 'clase' => 'h-24 w-24'])
        <h1 class="text-2xl font-bold leading-tight">{{ $equipo->nombre }}</h1>
    </div>
</section>

<section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
    <div class="bg-green-100 px-3 py-2 text-xs font-bold text-green-900">Director técnico</div>

    <div class="flex items-center gap-1.5 px-3 py-2">
        <span class="w-6 shrink-0 rounded bg-gray-900 py-0.5 text-center text-[11px] font-bold text-white">DT</span>

        @if ($equipo->url_dt_foto)
            <img src="{{ $equipo->url_dt_foto }}" alt="Foto del DT {{ $equipo->dt_nombre }}" class="h-9 w-9 shrink-0 rounded-full bg-gray-100 object-cover">
        @else
            <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-xs font-bold text-green-900">{{ $inicialesDt }}</span>
        @endif

        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold leading-tight">{{ $equipo->dt_nombre }}</p>
            <p class="mt-0.5 flex flex-wrap items-center gap-1 text-xs text-gray-600">
                @if ($edadDt)
                    <span>{{ $edadDt }} años</span>
                @endif
                @if ($grupoDt)
                    <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-900 ring-1 ring-amber-400">{{ $grupoDt }}</span>
                @endif
            </p>
        </div>
    </div>
</section>

<p class="text-sm text-gray-700">
    {{ $jugadores->count() }} jugadores ·
    @foreach (\App\Models\Jugador::CATEGORIAS as $clave => $nombre)
        {{ $nombre }}: {{ $porCategoria[$clave] ?? 0 }}
        @if (! $loop->last)
            ·
        @endif
    @endforeach
</p>

@forelse ($grupos as $grupo)
    <section class="overflow-hidden rounded-xl border border-gray-200 bg-white">
        <div class="flex items-center gap-1.5 bg-green-100 px-3 py-2 text-xs font-bold text-green-900">
            <span class="flex-1">{{ $grupo['titulo'] }}</span>
            <span class="w-14 shrink-0 text-center">Cat.</span>
            <span class="w-6 shrink-0 text-center" role="img" aria-label="Goles" title="Goles">⚽</span>
            <span class="flex w-6 shrink-0 justify-center" title="Tarjetas amarillas"><span class="h-4 w-3 rounded-sm bg-yellow-400" role="img" aria-label="Tarjetas amarillas"></span></span>
            <span class="flex w-6 shrink-0 justify-center" title="Tarjetas rojas"><span class="h-4 w-3 rounded-sm bg-red-600" role="img" aria-label="Tarjetas rojas"></span></span>
        </div>

        <div class="divide-y divide-gray-100">
            @foreach ($grupo['jugadores'] as $jugador)
                @php
                    $g = (int) $jugador->goles_count;
                    $a = (int) ($amarillas[$jugador->id] ?? 0);
                    $r = (int) ($rojas[$jugador->id] ?? 0);
                @endphp

                <div class="flex items-center gap-1.5 px-3 py-2">
                    @if ($jugador->numero_camiseta !== null)
                        <span class="w-6 shrink-0 rounded bg-gray-900 py-0.5 text-center text-[11px] font-bold text-white">{{ $jugador->numero_camiseta }}</span>
                    @else
                        <span class="w-6 shrink-0 rounded bg-gray-200 py-0.5 text-center text-[11px] font-bold text-gray-500">–</span>
                    @endif

                    @if ($jugador->foto)
                        <img src="{{ $jugador->url_foto }}" alt="Foto de {{ $jugador->nombre_completo }}" class="h-9 w-9 shrink-0 rounded-full bg-gray-100 object-cover">
                    @else
                        <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-xs font-bold text-green-900">{{ $jugador->iniciales }}</span>
                    @endif

                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold leading-tight">{{ $jugador->nombre_completo }}</p>
                        <p class="mt-0.5 flex flex-wrap items-center gap-1 text-xs text-gray-600">
                            @if ($jugador->edad)
                                <span>{{ $jugador->edad }} años</span>
                            @endif
                            @if ($jugador->grupo_edad)
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wide text-amber-900 ring-1 ring-amber-400">{{ $jugador->grupo_edad }}</span>
                            @endif
                        </p>
                    </div>

                    <span class="flex w-14 shrink-0 justify-center">
                        <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold ring-1 {{ $colorDe($jugador->categoria_nombre) }}">{{ $jugador->categoria_nombre }}</span>
                    </span>
                    <span class="w-6 shrink-0 text-center text-sm {{ $g > 0 ? 'font-bold' : 'text-gray-400' }}">{{ $g }}</span>
                    <span class="w-6 shrink-0 text-center text-sm {{ $a > 0 ? 'font-bold' : 'text-gray-400' }}">{{ $a }}</span>
                    <span class="w-6 shrink-0 text-center text-sm {{ $r > 0 ? 'font-bold' : 'text-gray-400' }}">{{ $r }}</span>
                </div>
            @endforeach
        </div>
    </section>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Este equipo todavía no tiene jugadores inscritos.
    </div>
@endforelse
@endsection
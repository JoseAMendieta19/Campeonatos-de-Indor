@php
    $e = $campeonato->estado;
    $sinPlayoff = ($campeonato->cupos_playoff ?? 0) === 0;

    // Estado de cada paso de la fase final.
    $nota1 = $e === 'primera_fase' ? 'En curso' : 'Listo';

    if ($e === 'primera_fase') {
        $nota2 = 'Pendiente';
        $nota3 = 'Pendiente';
    } elseif ($e === 'primera_fase_cerrada') {
        $nota2 = $sinPlayoff ? 'No aplica' : 'En curso';
        $nota3 = $sinPlayoff ? 'En curso' : 'Pendiente';
    } else {
        $nota2 = $sinPlayoff ? 'No aplica' : 'Listo';
        $nota3 = 'En curso';
    }

    $pestanas = match ($grupo) {
        'equipos' => [
            ['texto' => 'Equipos', 'url' => route('admin.equipos.index', $campeonato), 'activa' => request()->routeIs('admin.equipos.*'), 'nota' => null],
            ['texto' => 'Cupos', 'url' => route('admin.cupos.edit', $campeonato), 'activa' => request()->routeIs('admin.cupos.*'), 'nota' => null],
        ],
        'calendario' => [
            ['texto' => 'Calendario', 'url' => route('admin.calendario.index', $campeonato), 'activa' => request()->routeIs('admin.calendario.*'), 'nota' => null],
            ['texto' => 'Publicar', 'url' => route('admin.dias.index', $campeonato), 'activa' => request()->routeIs('admin.dias.*'), 'nota' => null],
        ],
        default => [
            ['texto' => '1. Cerrar fase', 'url' => route('admin.cierre.show', $campeonato), 'activa' => request()->routeIs('admin.cierre.*'), 'nota' => $nota1],
            ['texto' => '2. Play off', 'url' => route('admin.sorteo.show', $campeonato), 'activa' => request()->routeIs('admin.sorteo.*'), 'nota' => $nota2],
            ['texto' => '3. Llaves', 'url' => route('admin.eliminatorias.show', $campeonato), 'activa' => request()->routeIs('admin.eliminatorias.*'), 'nota' => $nota3],
        ],
    };
@endphp

<nav aria-label="Secciones de este módulo" class="flex gap-2">
    @foreach ($pestanas as $p)
        <a href="{{ $p['url'] }}"
           @if ($p['activa']) aria-current="page" @endif
           class="flex-1 min-h-11 rounded-lg border px-2 py-2 text-center text-sm font-semibold {{ $p['activa'] ? 'border-green-800 bg-green-800 text-white' : 'border-gray-400 bg-white text-gray-800' }}">
            {{ $p['texto'] }}
            @if ($p['nota'])
                <span class="block text-xs font-normal">{{ $p['nota'] }}</span>
            @endif
        </a>
    @endforeach
</nav>
@php
    $hayDirecto = $filas->contains(fn ($f) => $f['zona'] === 'directo');
    $hayPlayoff = $filas->contains(fn ($f) => $f['zona'] === 'playoff');
    $hayElim = $filas->contains(fn ($f) => $f['zona'] === 'eliminado' || $f['equipo']->eliminado);
@endphp

<div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-xs text-gray-700">
            <tr>
                <th scope="col" class="px-2 py-2 text-left w-10">#</th>
                <th scope="col" class="px-2 py-2 text-left">Equipo</th>
                <th scope="col" class="px-2 py-2 text-center font-bold text-gray-900">Pts</th>
                <th scope="col" class="px-1 py-2 text-center">PJ</th>
                <th scope="col" class="px-1 py-2 text-center">PG</th>
                <th scope="col" class="px-1 py-2 text-center">PE</th>
                <th scope="col" class="px-1 py-2 text-center">PP</th>
                <th scope="col" class="px-1 py-2 text-center">GF</th>
                <th scope="col" class="px-1 py-2 text-center">GC</th>
                <th scope="col" class="px-1 py-2 text-center">DG</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $fila)
                @php
                    $colorPos = match (true) {
                        (bool) $fila['equipo']->eliminado => 'bg-red-700 text-white',
                        $fila['zona'] === 'directo' => 'bg-green-600 text-white',
                        $fila['zona'] === 'playoff' => 'bg-yellow-400 text-gray-900',
                        $fila['zona'] === 'eliminado' => 'bg-red-600 text-white',
                        default => 'bg-gray-100 text-gray-800',
                    };
                @endphp
                <tr class="border-t border-gray-200">
                    <td class="px-2 py-2">
                        <span class="flex h-7 w-7 items-center justify-center rounded-md text-xs font-bold {{ $colorPos }}">{{ $loop->iteration }}</span>
                    </td>
                    <th scope="row" class="px-2 py-2 text-left font-semibold">
                        <span class="flex items-center gap-2">
                            @if ($fila['equipo']->url_escudo)
                                <img src="{{ $fila['equipo']->url_escudo }}" alt="" class="h-7 w-7 shrink-0 rounded-full object-cover bg-gray-100">
                            @else
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-gray-200 text-[10px] font-bold text-gray-700">{{ $fila['equipo']->iniciales }}</span>
                            @endif
                            <span class="min-w-0">
                                <span class="block">{{ $fila['equipo']->nombre }}</span>
                                @if ($fila['equipo']->eliminado)
                                    <span class="block text-xs font-bold text-red-800">Eliminado por no presentaciones</span>
                                @endif
                                @if ($admin && $fila['empatado'])
                                    <span class="block text-xs font-bold text-orange-800">Empate total</span>
                                @endif
                            </span>
                        </span>
                    </th>
                    <td class="px-2 py-2 text-center text-base font-extrabold">{{ $fila['pts'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['pj'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['g'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['e'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['p'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['gf'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['gc'] }}</td>
                    <td class="px-1 py-2 text-center">{{ $fila['dg'] > 0 ? '+'.$fila['dg'] : $fila['dg'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>

<ul class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-700">
    @if ($hayDirecto)
        <li class="flex items-center gap-1"><span class="h-3 w-3 rounded-sm bg-green-600"></span> Pasa directo</li>
    @endif
    @if ($hayPlayoff)
        <li class="flex items-center gap-1"><span class="h-3 w-3 rounded-sm bg-yellow-400"></span> Play off</li>
    @endif
    @if ($hayElim)
        <li class="flex items-center gap-1"><span class="h-3 w-3 rounded-sm bg-red-600"></span> Eliminado</li>
    @endif
</ul>

<p class="text-xs text-gray-600">
    Pts puntos · PJ jugados · PG ganados · PE empatados · PP perdidos · GF goles a favor · GC goles en contra · DG diferencia de gol.
    Desempate: diferencia de gol y luego goles a favor.
</p>
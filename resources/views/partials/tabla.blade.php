<div class="overflow-x-auto rounded-xl border border-gray-200 bg-white">
    <table class="w-full text-sm">
        <thead class="bg-gray-100 text-xs text-gray-700">
            <tr>
                <th scope="col" class="px-2 py-2 text-left">#</th>
                <th scope="col" class="px-2 py-2 text-left">Equipo</th>
                <th scope="col" class="px-1 py-2 text-center">PJ</th>
                <th scope="col" class="px-1 py-2 text-center">G</th>
                <th scope="col" class="px-1 py-2 text-center">E</th>
                <th scope="col" class="px-1 py-2 text-center">P</th>
                <th scope="col" class="px-1 py-2 text-center">GF</th>
                <th scope="col" class="px-1 py-2 text-center">DG</th>
                <th scope="col" class="px-2 py-2 text-center">Pts</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($filas as $fila)

                @php
                    $colorFila = match (true) {
                        (bool) $fila['equipo']->eliminado => 'bg-red-50 text-red-800',
                        $fila['zona'] === 'directo' => 'bg-green-50',
                        $fila['zona'] === 'playoff' => 'bg-yellow-50',
                        $fila['zona'] === 'eliminado' => 'bg-red-50',
                        default => '',
                    };
                @endphp
                <tr class="border-t border-gray-200 {{ $colorFila }}">
                    <td class="px-2 py-3">{{ $loop->iteration }}</td>
                    <th scope="row" class="px-2 py-3 text-left font-semibold">
                        {{ $fila['equipo']->nombre }}
                        @if ($fila['equipo']->eliminado)
                            <span class="block text-xs font-bold">Eliminado por no presentaciones</span>
                        @endif
                        @if (! $fila['equipo']->eliminado && $fila['zona'] === 'directo')
                            <span class="block text-xs font-normal text-green-800">Pasa directo</span>
                        @endif
                        @if (! $fila['equipo']->eliminado && $fila['zona'] === 'playoff')
                            <span class="block text-xs font-normal text-yellow-800">Play off</span>
                        @endif
                        @if (! $fila['equipo']->eliminado && $fila['zona'] === 'eliminado')
                            <span class="block text-xs font-normal text-red-800">Zona de eliminación</span>
                        @endif
                        @if ($admin && $fila['empatado'])
                            <span class="block text-xs font-bold text-orange-800">Empate total</span>
                        @endif
                    </th>
                    <td class="px-1 py-3 text-center">{{ $fila['pj'] }}</td>
                    <td class="px-1 py-3 text-center">{{ $fila['g'] }}</td>
                    <td class="px-1 py-3 text-center">{{ $fila['e'] }}</td>
                    <td class="px-1 py-3 text-center">{{ $fila['p'] }}</td>
                    <td class="px-1 py-3 text-center">{{ $fila['gf'] }}</td>
                    <td class="px-1 py-3 text-center">{{ $fila['dg'] > 0 ? '+'.$fila['dg'] : $fila['dg'] }}</td>
                    <td class="px-2 py-3 text-center font-bold">{{ $fila['pts'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<p class="text-xs text-gray-600">
    PJ jugados · G ganados · E empatados · P perdidos · GF goles a favor · DG diferencia de gol · Pts puntos.
    Desempate: diferencia de gol y luego goles a favor.
</p>
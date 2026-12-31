<ul class="space-y-3">
    @foreach ($dia['partidos'] as $partido)
        <li class="flex flex-col gap-2 text-sm sm:flex-row sm:items-center sm:justify-between">
            <span>
                <span class="text-gray-600">{{ substr($partido->hora ?? '', 0, 5) }}</span> ·
                {{ $partido->local->nombre }}
                <strong>{{ $partido->yaSeJugo() ? ($partido->goles_local ?? '-').' - '.($partido->goles_visitante ?? '-') : 'vs' }}</strong>
                {{ $partido->visitante->nombre }}
                <span class="block text-xs text-gray-600">{{ $partido->etiqueta_fecha }}</span>
            </span>

            @if ($partido->yaSeJugo())
                <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'dias', 'seccion' => $seccion]) }}"
                   class="shrink-0 whitespace-nowrap rounded-lg border border-green-800 px-4 py-3 text-center font-semibold text-green-800">
                    <span aria-hidden="true">✓</span> Resultado {{ $partido->goles_local ?? '-' }}-{{ $partido->goles_visitante ?? '-' }}
                </a>
            @else
                <a href="{{ route('admin.resultados.edit', [$partido, 'volver' => 'dias', 'seccion' => $seccion]) }}"
                   class="shrink-0 whitespace-nowrap rounded-lg bg-green-800 px-4 py-3 text-center font-semibold text-white">
                    Registrar resultado
                </a>
            @endif
        </li>
    @endforeach
</ul>
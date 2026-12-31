<div class="flex items-center gap-1" data-contador>
    @if ($etiqueta !== '')
        <span class="mr-1 text-xs font-medium text-gray-600">{{ $etiqueta }}</span>
    @endif

    <button type="button" data-menos aria-label="Quitar {{ $accion }} a {{ $quien }}"
            class="h-10 w-10 shrink-0 rounded-lg border border-gray-300 bg-white text-xl font-bold leading-none text-gray-800 active:bg-gray-100 disabled:opacity-40">−</button>

    <input id="{{ $id }}" name="{{ $nombre }}" type="number" min="0" max="{{ $max }}" step="1" inputmode="numeric"
           value="{{ $valor }}" data-tipo="{{ $tipo }}" aria-label="{{ $accion === 'amarilla' ? 'Amarillas' : ($accion === 'gol' ? 'Goles' : 'Autogoles') }} de {{ $quien }}"
           class="h-10 w-12 rounded-lg border border-gray-300 bg-white text-center font-semibold tabular-nums [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none">

    <button type="button" data-mas aria-label="Agregar {{ $accion }} a {{ $quien }}"
            class="h-10 w-10 shrink-0 rounded-lg border border-green-800 bg-green-800 text-xl font-bold leading-none text-white active:bg-green-900 disabled:opacity-40">+</button>
</div>
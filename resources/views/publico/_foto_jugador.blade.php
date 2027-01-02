@if ($jugador->foto)
    <img src="{{ $jugador->url_foto }}" alt="" class="h-9 w-9 shrink-0 rounded-full bg-gray-100 object-cover">
@else
    <span aria-hidden="true" class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-green-100 text-xs font-bold text-green-900">{{ $jugador->iniciales }}</span>
@endif
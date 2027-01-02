@if ($equipo->url_escudo)
    <img src="{{ $equipo->url_escudo }}" alt="Escudo de {{ $equipo->nombre }}" class="{{ $clase }} shrink-0 rounded-full bg-gray-100 object-cover">
@else
    <span aria-hidden="true" class="{{ $clase }} flex shrink-0 items-center justify-center rounded-full bg-gray-200 text-sm font-bold text-gray-700">{{ $equipo->iniciales }}</span>
@endif
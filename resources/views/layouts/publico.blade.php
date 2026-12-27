@extends('layouts.base')

@section('contenido')
<header class="bg-green-800 text-white p-4">
    <p class="text-xs uppercase tracking-wide text-green-100">Campeonato</p>
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}" class="text-2xl font-bold">{{ $campeonato->nombre }}</a>
</header>

<main class="p-4 pb-28 max-w-2xl mx-auto space-y-3">
    @yield('publico')
</main>

<nav aria-label="Secciones" class="fixed bottom-0 inset-x-0 bg-white border-t border-gray-300 flex">
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}"
       @if (request()->routeIs('publico.campeonato', 'publico.equipo')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.campeonato', 'publico.equipo') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Equipos
    </a>
    <a href="{{ route('publico.partidos', $campeonato->slug) }}"
       @if (request()->routeIs('publico.partidos', 'publico.partido')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.partidos', 'publico.partido') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Partidos
    </a>
    <a href="{{ route('publico.tabla', $campeonato->slug) }}"
       @if (request()->routeIs('publico.tabla')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.tabla') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Tabla
    </a>
    <a href="{{ route('publico.llaves', $campeonato->slug) }}"
       @if (request()->routeIs('publico.llaves')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.llaves') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Llaves
    </a>
    <a href="{{ route('publico.goleadores', $campeonato->slug) }}"
       @if (request()->routeIs('publico.goleadores')) aria-current="page" @endif
       class="flex-1 text-center py-4 px-1 text-xs sm:text-sm font-semibold {{ request()->routeIs('publico.goleadores') ? 'bg-green-100 text-green-900' : 'text-gray-700' }}">
        Goleadores
    </a>
</nav>
@endsection
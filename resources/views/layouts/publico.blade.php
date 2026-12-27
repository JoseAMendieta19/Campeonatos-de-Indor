@extends('layouts.base')

@section('contenido')
<header class="bg-green-800 text-white p-4">
    <p class="text-xs uppercase tracking-wide text-green-100">Campeonato</p>
    <a href="{{ route('publico.campeonato', $campeonato->slug) }}" class="text-2xl font-bold">{{ $campeonato->nombre }}</a>
</header>

<main class="p-4 max-w-2xl mx-auto space-y-3">
    @yield('publico')
</main>
@endsection
@extends('layouts.base')

@section('contenido')
<header class="bg-green-800 text-white p-4 flex items-center justify-between">
    <a href="{{ route('admin.campeonatos.index') }}" class="text-xl font-bold">Panel del organizador</a>
    <form method="POST" action="{{ route('salir') }}">
        @csrf
        <button type="submit" class="rounded-lg border border-white px-4 py-2 text-sm">Salir</button>
    </form>
</header>

<main class="p-4 max-w-3xl mx-auto space-y-4">
    @if (session('ok'))
        <div role="status" class="rounded-lg border border-green-800 bg-green-100 p-3 font-medium">
            {{ session('ok') }}
        </div>
    @endif

        @if (session('error'))
        <div role="alert" class="rounded-lg border border-red-700 bg-red-100 p-3 font-medium">
            {{ session('error') }}
        </div>
    @endif

    @yield('admin')
</main>
@endsection
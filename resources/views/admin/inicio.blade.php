@extends('layouts.base')

@section('titulo', 'Inicio')

@section('contenido')
<header class="bg-green-800 text-white p-4 flex items-center justify-between">
    <h1 class="text-xl font-bold">Panel del organizador</h1>
    <form method="POST" action="{{ route('salir') }}">
        @csrf
        <button type="submit" class="rounded-lg border border-white px-4 py-2 text-sm">Salir</button>
    </form>
</header>

<main class="p-4">
    <p>Hola, {{ auth()->user()->name }}. Aquí irán tus campeonatos.</p>
</main>
@endsection
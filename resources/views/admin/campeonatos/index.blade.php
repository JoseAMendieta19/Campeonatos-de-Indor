@extends('layouts.admin')

@section('titulo', 'Campeonatos')

@section('admin')
<div class="flex items-center justify-between gap-3">
    <h1 class="text-2xl font-bold">Campeonatos</h1>
    <a href="{{ route('admin.campeonatos.create') }}" class="rounded-lg bg-orange-700 text-white px-4 py-3 font-semibold">Nuevo campeonato</a>
</div>

@forelse ($campeonatos as $campeonato)
        <article class="bg-white rounded-xl border border-gray-200 p-4 flex items-center justify-between gap-3">
        <div>
            <h2 class="font-bold text-lg">{{ $campeonato->nombre }}</h2>
            <p class="text-sm text-gray-600">Enlace público: /c/{{ $campeonato->slug }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('admin.campeonatos.show', $campeonato) }}" class="rounded-lg bg-green-800 text-white px-4 py-3 font-semibold">Abrir</a>
            <a href="{{ route('admin.campeonatos.edit', $campeonato) }}" class="rounded-lg border border-green-800 text-green-800 px-4 py-3 font-semibold">Editar</a>
        </div>
    </article>
@empty
    <div class="bg-white rounded-xl border border-gray-200 p-6 text-center text-gray-600">
        Aún no hay campeonatos. Crea el primero con el botón "Nuevo campeonato".
    </div>
@endforelse
@endsection
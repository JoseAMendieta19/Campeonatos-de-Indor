@extends('layouts.admin')

@section('titulo', 'Editar campeonato')

@section('admin')
<h1 class="text-2xl font-bold">Editar campeonato</h1>

<form method="POST" action="{{ route('admin.campeonatos.update', $campeonato) }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.campeonatos._formulario')
</form>
@endsection
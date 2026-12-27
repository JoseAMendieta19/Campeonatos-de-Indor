@extends('layouts.admin')

@section('titulo', 'Nuevo campeonato')

@section('admin')
<h1 class="text-2xl font-bold">Nuevo campeonato</h1>

<form method="POST" action="{{ route('admin.campeonatos.store') }}" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @include('admin.campeonatos._formulario')
</form>
@endsection
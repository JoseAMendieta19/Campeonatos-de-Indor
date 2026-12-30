@extends('layouts.admin')

@section('titulo', 'Editar equipo')

@section('admin')
<h1 class="text-2xl font-bold">Editar equipo</h1>

<form method="POST" action="{{ route('admin.equipos.update', $equipo) }}" enctype="multipart/form-data" class="bg-white rounded-xl border border-gray-200 p-4 space-y-4">
    @method('PUT')
    @include('admin.equipos._formulario')
</form>
@endsection
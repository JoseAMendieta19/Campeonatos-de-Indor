@extends('layouts.publico')

@section('titulo', 'Tabla de posiciones')

@section('publico')
<h1 class="text-2xl font-bold">Tabla de posiciones</h1>

@include('partials.tabla', ['filas' => $filas, 'admin' => false])
@endsection
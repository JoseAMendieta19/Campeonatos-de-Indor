@extends('layouts.publico')

@section('titulo', 'Goleadores')

@section('publico')
<h1 class="text-2xl font-bold">Goleadores</h1>

@include('partials.goleadores', ['goleadores' => $goleadores])
@endsection
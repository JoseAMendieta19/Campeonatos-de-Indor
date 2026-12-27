@extends('layouts.base')

@section('titulo', 'Ingresar')

@section('contenido')
<main class="min-h-screen flex items-center justify-center p-4">
    <form method="POST" action="{{ route('login') }}" class="w-full max-w-sm bg-white rounded-xl shadow p-6 space-y-4">
        @csrf
        <h1 class="text-2xl font-bold">Panel del organizador</h1>

        <div>
            <label for="email" class="block text-sm font-medium">Correo</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        </div>

        <div>
            <label for="password" class="block text-sm font-medium">Contraseña</label>
            <input id="password" name="password" type="password" required
                   class="mt-1 w-full rounded-lg border border-gray-300 p-3">
        </div>

        @error('email')
            <p class="text-sm text-red-700">{{ $message }}</p>
        @enderror

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="recordar" value="1"> Mantener sesión iniciada
        </label>

        <button type="submit" class="w-full rounded-lg bg-green-800 text-white py-3 font-semibold">Entrar</button>
    </form>
</main>
@endsection
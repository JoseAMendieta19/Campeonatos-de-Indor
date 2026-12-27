<?php

use App\Http\Controllers\Admin\CampeonatoController;
use App\Http\Controllers\Admin\EquipoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\JugadorController;
use App\Http\Controllers\Publico\CampeonatoPublicoController;

Route::redirect('/', '/ingresar');

Route::get('/c/{campeonato:slug}', [CampeonatoPublicoController::class, 'inicio'])
    ->name('publico.campeonato');

Route::get('/c/{campeonato:slug}/equipos/{equipo}', [CampeonatoPublicoController::class, 'equipo'])
    ->scopeBindings()
    ->name('publico.equipo');

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [SesionController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'entrar'])->middleware('throttle:5,1');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/campeonatos')->name('admin.inicio');
    Route::post('/salir', [SesionController::class, 'salir'])->name('salir');

    Route::resource('campeonatos', CampeonatoController::class)
        ->except(['destroy'])
        ->names('admin.campeonatos');

    Route::resource('campeonatos.equipos', EquipoController::class)
        ->except(['show', 'destroy'])
        ->shallow()
        ->names('admin.equipos');
    
        Route::resource('equipos.jugadores', JugadorController::class)
        ->except(['show'])
        ->shallow()
        ->parameters(['jugadores' => 'jugador'])
        ->names('admin.jugadores');
});


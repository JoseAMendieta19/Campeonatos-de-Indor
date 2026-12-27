<?php

use App\Http\Controllers\Admin\CampeonatoController;
use App\Http\Controllers\Admin\EquipoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\JugadorController;
use App\Http\Controllers\Publico\CampeonatoPublicoController;
use App\Http\Controllers\Admin\CalendarioController;
use App\Http\Controllers\Admin\FechaController;
use App\Http\Controllers\Admin\PartidoController;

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
    
    Route::get('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'index'])->name('admin.calendario.index');
    Route::post('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'generar'])->name('admin.calendario.generar');
    Route::delete('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'reiniciar'])->name('admin.calendario.reiniciar');

    Route::get('fechas/{fecha}', [FechaController::class, 'show'])->name('admin.fechas.show');
    Route::post('fechas/{fecha}/programar', [FechaController::class, 'programar'])->name('admin.fechas.programar');
    Route::post('fechas/{fecha}/limpiar', [FechaController::class, 'limpiar'])->name('admin.fechas.limpiar');
    Route::post('fechas/{fecha}/publicar', [FechaController::class, 'publicar'])->name('admin.fechas.publicar');

    Route::resource('fechas.partidos', PartidoController::class)
        ->except(['index', 'show'])
        ->shallow()
        ->names('admin.partidos');

    Route::resource('equipos.jugadores', JugadorController::class)
        ->except(['show'])
        ->shallow()
        ->parameters(['jugadores' => 'jugador'])
        ->names('admin.jugadores');
});


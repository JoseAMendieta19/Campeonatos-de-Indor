<?php

use App\Http\Controllers\Admin\CampeonatoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/ingresar');

Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [SesionController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'entrar'])->middleware('throttle:5,1');
});

Route::middleware('auth')->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/campeonatos')->name('admin.inicio');
    Route::post('/salir', [SesionController::class, 'salir'])->name('salir');

    Route::resource('campeonatos', CampeonatoController::class)
        ->except(['show', 'destroy'])
        ->names('admin.campeonatos');
});
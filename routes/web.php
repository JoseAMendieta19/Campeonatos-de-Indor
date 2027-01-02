<?php

use App\Http\Controllers\Admin\CalendarioController;
use App\Http\Controllers\Admin\CampeonatoController;
use App\Http\Controllers\Admin\DiaController;
use App\Http\Controllers\Admin\EquipoController;
use App\Http\Controllers\Admin\FechaController;
use App\Http\Controllers\Admin\JugadorController;
use App\Http\Controllers\Admin\PartidoController;
use App\Http\Controllers\Publico\CampeonatoPublicoController;
use App\Http\Controllers\SesionController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\ResultadoController;
use App\Http\Controllers\Admin\TablaController;
use App\Http\Controllers\Admin\TarjetaController;
use App\Http\Controllers\Admin\NoPresentacionController;
use App\Http\Controllers\Admin\CupoController;
use App\Http\Controllers\Admin\CierrePrimeraFaseController;
use App\Http\Controllers\Admin\SorteoController;
use App\Http\Controllers\Admin\LlaveController;
use App\Http\Controllers\Admin\EliminatoriaController;
use App\Http\Controllers\Publico\PartidoPublicoController;
use App\Http\Controllers\Admin\InscripcionController;

Route::redirect('/', '/ingresar');

// ---------- Público (sin login) ----------
Route::get('/c/{campeonato:slug}', [CampeonatoPublicoController::class, 'partidos'])
    ->name('publico.campeonato');

Route::get('/c/{campeonato:slug}/equipos', [CampeonatoPublicoController::class, 'equipos'])
    ->name('publico.equipos');
    
Route::get('/c/{campeonato:slug}/equipos/{equipo}', [CampeonatoPublicoController::class, 'equipo'])
    ->scopeBindings()
    ->name('publico.equipo');

Route::get('/c/{campeonato:slug}/partidos/{dia?}', [CampeonatoPublicoController::class, 'partidos'])
    ->where('dia', '[0-9]{4}-[0-9]{2}-[0-9]{2}')
    ->name('publico.partidos');

Route::get('/c/{campeonato:slug}/tabla', [CampeonatoPublicoController::class, 'tabla'])->name('publico.tabla');
Route::get('/c/{campeonato:slug}/goleadores', [CampeonatoPublicoController::class, 'goleadores'])->name('publico.goleadores');

Route::get('c/{campeonato:slug}/partido/{partido}', [PartidoPublicoController::class, 'partido'])
    ->whereNumber('partido')
    ->name('publico.partido');

Route::get('c/{campeonato:slug}/llaves', [PartidoPublicoController::class, 'llaves'])
    ->name('publico.llaves');

// ---------- Login ----------
Route::middleware('guest')->group(function () {
    Route::get('/ingresar', [SesionController::class, 'formulario'])->name('login');
    Route::post('/ingresar', [SesionController::class, 'entrar'])->middleware('throttle:5,1');
});

// ---------- Panel del organizador ----------
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::redirect('/', '/admin/campeonatos')->name('admin.inicio');
    Route::post('/salir', [SesionController::class, 'salir'])->name('salir');

    Route::resource('campeonatos', CampeonatoController::class)
        ->except(['destroy'])
        ->names('admin.campeonatos');
    Route::delete('campeonatos/{campeonato}', [CampeonatoController::class, 'destroy'])->name('admin.campeonatos.destroy');
    Route::get('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'index'])->name('admin.calendario.index');
    Route::post('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'generar'])->name('admin.calendario.generar');
    Route::delete('campeonatos/{campeonato}/calendario', [CalendarioController::class, 'reiniciar'])->name('admin.calendario.reiniciar');

    Route::get('fechas/{fecha}', [FechaController::class, 'show'])->name('admin.fechas.show');
    Route::post('fechas/{fecha}/programar', [FechaController::class, 'programar'])->name('admin.fechas.programar');
    Route::post('fechas/{fecha}/limpiar', [FechaController::class, 'limpiar'])->name('admin.fechas.limpiar');

    Route::get('campeonatos/{campeonato}/dias', [DiaController::class, 'index'])->name('admin.dias.index');
    Route::post('campeonatos/{campeonato}/dias/{dia}/publicar', [DiaController::class, 'publicar'])
        ->where('dia', '[0-9]{4}-[0-9]{2}-[0-9]{2}')
        ->name('admin.dias.publicar');
    
    Route::get('campeonatos/{campeonato}/tabla', [TablaController::class, 'index'])->name('admin.tabla.index');

    Route::get('campeonatos/{campeonato}/tarjetas', [TarjetaController::class, 'index'])->name('admin.tarjetas.index');
    Route::get('equipos/{equipo}/tarjetas', [TarjetaController::class, 'equipo'])->name('admin.tarjetas.equipo');
    Route::post('tarjetas/{tarjeta}/pago', [TarjetaController::class, 'alternarPago'])->name('admin.tarjetas.pago');
    Route::post('equipos/{equipo}/tarjetas/pagar', [TarjetaController::class, 'pagarTodas'])->name('admin.tarjetas.pagar-todas');

    Route::get('equipos/{equipo}/inscripcion', [InscripcionController::class, 'edit'])->name('admin.inscripciones.edit');
    Route::put('equipos/{equipo}/inscripcion', [InscripcionController::class, 'update'])->name('admin.inscripciones.update');

    Route::post('partidos/{partido}/no-presentacion', [NoPresentacionController::class, 'store'])->name('admin.no-presentacion.store');
    Route::delete('partidos/{partido}/no-presentacion', [NoPresentacionController::class, 'destroy'])->name('admin.no-presentacion.destroy');
    Route::put('partidos/{partido}/no-presentacion', [NoPresentacionController::class, 'update'])->name('admin.no-presentacion.update');

    Route::get('campeonatos/{campeonato}/cupos', [CupoController::class, 'edit'])->name('admin.cupos.edit');
    Route::put('campeonatos/{campeonato}/cupos', [CupoController::class, 'update'])->name('admin.cupos.update');

    Route::get('campeonatos/{campeonato}/cierre', [CierrePrimeraFaseController::class, 'show'])->name('admin.cierre.show');
    Route::post('campeonatos/{campeonato}/cierre', [CierrePrimeraFaseController::class, 'store'])->name('admin.cierre.store');
    Route::delete('campeonatos/{campeonato}/cierre', [CierrePrimeraFaseController::class, 'destroy'])->name('admin.cierre.destroy');

    // Los partidos ya vienen armados: solo se programa o se quita el horario.
    Route::get('partidos/{partido}/edit', [PartidoController::class, 'edit'])->name('admin.partidos.edit');
    Route::put('partidos/{partido}', [PartidoController::class, 'update'])->name('admin.partidos.update');
    Route::delete('partidos/{partido}/horario', [PartidoController::class, 'quitarHorario'])->name('admin.partidos.horario.quitar');

    Route::get('partidos/{partido}/resultado', [ResultadoController::class, 'edit'])->name('admin.resultados.edit');
    Route::put('partidos/{partido}/resultado', [ResultadoController::class, 'update'])->name('admin.resultados.update');
    Route::delete('partidos/{partido}/resultado', [ResultadoController::class, 'destroy'])->name('admin.resultados.destroy');

    Route::resource('campeonatos.equipos', EquipoController::class)
        ->except(['show'])
        ->shallow()
        ->names('admin.equipos');

    Route::resource('equipos.jugadores', JugadorController::class)
        ->except(['show'])
        ->shallow()
        ->parameters(['jugadores' => 'jugador'])
        ->names('admin.jugadores');
    
    Route::get('campeonatos/{campeonato}/sorteo', [SorteoController::class, 'show'])->name('admin.sorteo.show');
    Route::post('campeonatos/{campeonato}/sorteo/automatico', [SorteoController::class, 'automatico'])->name('admin.sorteo.automatico');
    Route::post('campeonatos/{campeonato}/sorteo/manual', [SorteoController::class, 'manual'])->name('admin.sorteo.manual');
    Route::delete('campeonatos/{campeonato}/sorteo', [SorteoController::class, 'destroy'])->name('admin.sorteo.destroy');

    Route::put('llaves/{llave}/penales', [LlaveController::class, 'penales'])->name('admin.llaves.penales');

    Route::get('campeonatos/{campeonato}/eliminatorias', [EliminatoriaController::class, 'show'])->name('admin.eliminatorias.show');
    Route::post('campeonatos/{campeonato}/eliminatorias/automatico', [EliminatoriaController::class, 'automatico'])->name('admin.eliminatorias.automatico');
    Route::post('campeonatos/{campeonato}/eliminatorias/manual', [EliminatoriaController::class, 'manual'])->name('admin.eliminatorias.manual');
    Route::delete('campeonatos/{campeonato}/eliminatorias', [EliminatoriaController::class, 'destroy'])->name('admin.eliminatorias.destroy');
});
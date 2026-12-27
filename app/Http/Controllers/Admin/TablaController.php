<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Services\Estadisticas;

class TablaController extends Controller
{
    public function index(Campeonato $campeonato)
    {
        $filas = Estadisticas::tabla($campeonato);
        $goleadores = Estadisticas::goleadores($campeonato);

        return view('admin.tabla.index', compact('campeonato', 'filas', 'goleadores'));
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Services\Estadisticas;
use Illuminate\Http\Request;

class TablaController extends Controller
{
    public function index(Request $request, Campeonato $campeonato)
    {
        $seccion = $request->query('seccion') === 'goleadores' ? 'goleadores' : 'tabla';

        $filas = Estadisticas::tabla($campeonato);
        $goleadores = Estadisticas::goleadores($campeonato, 10);

        return view('admin.tabla.index', compact('campeonato', 'filas', 'goleadores', 'seccion'));
    }
}
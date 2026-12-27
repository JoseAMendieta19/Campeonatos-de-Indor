<?php

namespace App\Http\Controllers\Publico;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;

class CampeonatoPublicoController extends Controller
{
    public function inicio(Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->withCount('jugadores')->orderBy('nombre')->get();

        return view('publico.inicio', compact('campeonato', 'equipos'));
    }

    public function equipo(Campeonato $campeonato, Equipo $equipo)
    {
        $jugadores = $equipo->jugadores()->orderBy('apellidos')->orderBy('nombres')->get();
        $porCategoria = $jugadores->countBy('categoria');

        return view('publico.equipo', compact('campeonato', 'equipo', 'jugadores', 'porCategoria'));
    }
}
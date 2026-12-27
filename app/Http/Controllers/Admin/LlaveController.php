<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Llave;
use App\Services\Llaves;
use Illuminate\Http\Request;

class LlaveController extends Controller
{
    public function penales(Request $request, Llave $llave)
    {
        if (Llaves::siguienteRondaArmada($llave->fase)) {
            return back()->with('error', 'La siguiente ronda ya está armada. Para cambiar los penales, rehaz primero esa ronda.');
        }
        $campeonato = $llave->fase->campeonato;
        $resumen = Llaves::resumen($llave);

        if (! $resumen['empatado']) {
            return back()->with('error', 'Los penales solo se registran cuando ida y vuelta ya se jugaron y el global quedó empatado.');
        }

        $datos = $request->validate([
            'penales_a' => ['required', 'integer', 'min:0', 'max:30'],
            'penales_b' => ['required', 'integer', 'min:0', 'max:30'],
        ], [
            'penales_a.required' => 'Escribe los penales de los dos equipos.',
            'penales_b.required' => 'Escribe los penales de los dos equipos.',
            '*.integer' => 'Los penales deben ser números enteros.',
            '*.min' => 'Los penales no pueden ser negativos.',
        ]);

        if ((int) $datos['penales_a'] === (int) $datos['penales_b']) {
            return back()->withInput()->withErrors([
                'penales_a' => 'Los penales no pueden terminar empatados: alguien tiene que ganar.',
            ]);
        }

        $llave->penales_a = (int) $datos['penales_a'];
        $llave->penales_b = (int) $datos['penales_b'];
        $llave->ganador_id = $llave->penales_a > $llave->penales_b ? $llave->equipo_a_id : $llave->equipo_b_id;
        $llave->save();

        $ganador = $llave->ganador_id === $llave->equipo_a_id ? $llave->equipoA : $llave->equipoB;

        return back()->with('ok', 'Penales guardados: pasa '.$ganador->nombre.'.');
    }
}
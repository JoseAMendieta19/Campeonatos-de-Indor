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

        $resumen = Llaves::resumen($llave);

        if (! $resumen['empatado']) {
            return back()->with('error', 'Los penales solo se registran cuando los partidos de la llave ya se jugaron y quedó empatada.');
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

        return $this->volver($request, $llave)->with('ok', 'Penales guardados: pasa '.$ganador->nombre.'.');
    }

    /**
     * Si los penales se anotaron desde la pantalla de un resultado, vuelve al lugar de donde se entró.
     */
    private function volver(Request $request, Llave $llave)
    {
        $partido = $llave->partidos()->find($request->input('partido_id'));

        if (! $partido) {
            return back();
        }

        return match ($request->input('volver')) {
            'fecha' => redirect()->route('admin.fechas.show', $partido->fecha),
            'dias' => redirect()->route('admin.dias.index', [$llave->fase->campeonato, 'seccion' => $request->input('seccion')]),
            default => back(),
        };
    }
}
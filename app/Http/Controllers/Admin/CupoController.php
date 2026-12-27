<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use Illuminate\Http\Request;

class CupoController extends Controller
{
    public function edit(Request $request, Campeonato $campeonato)
    {
        $total = $campeonato->equipos()->count();
        $eliminadosPorFaltas = $campeonato->equipos()->where('eliminado', true)->count();
        $recomendado = $this->recomendar($total);

        $valores = $request->boolean('sugerido')
            ? $recomendado
            : [
                'directos' => $campeonato->cupos_directos,
                'playoff' => $campeonato->cupos_playoff,
                'eliminados' => $campeonato->cupos_eliminados,
            ];

        return view('admin.cupos.editar', compact('campeonato', 'total', 'eliminadosPorFaltas', 'recomendado', 'valores'));
    }

    public function update(Request $request, Campeonato $campeonato)
    {
        if ($campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Reábrela para cambiar los cupos.');
        }

        $datos = $request->validate([
            'directos' => ['required', 'integer', 'min:0', 'max:64'],
            'playoff' => ['required', 'integer', 'min:0', 'max:64'],
            'eliminados' => ['required', 'integer', 'min:0', 'max:64'],
        ], [
            'directos.required' => 'Escribe cuántos pasan directo (puede ser 0).',
            'playoff.required' => 'Escribe cuántos van a play off (puede ser 0).',
            'eliminados.required' => 'Escribe cuántos quedan eliminados (puede ser 0).',
            '*.integer' => 'Los cupos deben ser números enteros.',
            '*.min' => 'Los cupos no pueden ser negativos.',
        ]);

        $total = $campeonato->equipos()->count();
        $eliminadosPorFaltas = $campeonato->equipos()->where('eliminado', true)->count();
        $suma = $datos['directos'] + $datos['playoff'] + $datos['eliminados'];

        $errores = [];

        if ($suma !== $total) {
            $errores['directos'] = "La suma de los cupos es {$suma}, pero el campeonato tiene {$total} equipos. Deben coincidir.";
        }

        if ($datos['playoff'] % 2 !== 0) {
            $errores['playoff'] = 'El play off se juega por parejas: el número de equipos debe ser par.';
        }

        if ($datos['eliminados'] < $eliminadosPorFaltas) {
            $errores['eliminados'] = "Ya hay {$eliminadosPorFaltas} equipo(s) eliminado(s) por no presentaciones: los eliminados no pueden ser menos.";
        }

        if ($errores) {
            return back()->withErrors($errores)->withInput();
        }

        $campeonato->cupos_directos = $datos['directos'];
        $campeonato->cupos_playoff = $datos['playoff'];
        $campeonato->cupos_eliminados = $datos['eliminados'];
        $campeonato->save();

        return redirect()->route('admin.cupos.edit', $campeonato)->with('ok', 'Cupos guardados.');
    }

    /**
     * Sugerencia: llegar a 8 equipos en cuartos de final (directos + la mitad del play off).
     */
    private function recomendar(int $total): array
    {
        if ($total <= 8) {
            return ['directos' => $total, 'playoff' => 0, 'eliminados' => 0];
        }

        if ($total >= 12) {
            return ['directos' => 4, 'playoff' => 8, 'eliminados' => $total - 12];
        }

        $playoff = 2 * ($total - 8);

        return ['directos' => $total - $playoff, 'playoff' => $playoff, 'eliminados' => 0];
    }
}
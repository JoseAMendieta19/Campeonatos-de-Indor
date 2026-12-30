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
        $recomendado = $this->recomendar($total, $eliminadosPorFaltas);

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
            $mensaje = 'La primera fase está cerrada. Reábrela para cambiar los cupos.';

            if ($request->expectsJson()) {
                return response()->json(['message' => $mensaje, 'errors' => ['directos' => [$mensaje]]], 422);
            }

            return back()->with('error', $mensaje);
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

        $directos = (int) $datos['directos'];
        $playoff = (int) $datos['playoff'];
        $eliminados = (int) $datos['eliminados'];

        $total = $campeonato->equipos()->count();
        $eliminadosPorFaltas = $campeonato->equipos()->where('eliminado', true)->count();
        $suma = $directos + $playoff + $eliminados;

        $errores = [];

        if ($suma !== $total) {
            $errores['directos'] = "La suma de los cupos es {$suma}, pero el campeonato tiene {$total} equipos. Deben coincidir.";
        }

        if ($playoff % 2 !== 0) {
            $errores['playoff'] = 'El play off se juega por parejas: el número de equipos debe ser par.';
        }

        $llegan = $directos + intdiv($playoff, 2);

        if (! isset($errores['directos']) && ($llegan < 2 || $llegan % 2 !== 0)) {
            $errores['directos'] = "Con estos cupos llegarían {$llegan} equipos a la siguiente ronda: debe ser un número par de al menos 2 para poder armar los cruces.";
        }

        if ($eliminados < $eliminadosPorFaltas) {
            $errores['eliminados'] = "Ya hay {$eliminadosPorFaltas} equipo(s) eliminado(s) por no presentaciones: los eliminados no pueden ser menos.";
        }

        if ($errores) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'No se guardó.',
                    'errors' => collect($errores)->map(fn ($mensaje) => [$mensaje])->all(),
                ], 422);
            }

            return back()->withErrors($errores)->withInput();
        }

        $campeonato->cupos_directos = $directos;
        $campeonato->cupos_playoff = $playoff;
        $campeonato->cupos_eliminados = $eliminados;
        $campeonato->save();

        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Cupos guardados.',
                'valores' => ['directos' => $directos, 'playoff' => $playoff, 'eliminados' => $eliminados],
                'actualizar' => ['resumen' => $this->resumen($campeonato)],
            ]);
        }

        return redirect()->route('admin.cupos.edit', $campeonato)->with('ok', 'Cupos guardados.');
    }

    private function resumen(Campeonato $campeonato): string
    {
        return "Guardado: {$campeonato->cupos_directos} directos · {$campeonato->cupos_playoff} a play off · {$campeonato->cupos_eliminados} eliminados. "
            .'Llegarían '.($campeonato->cupos_directos + intdiv($campeonato->cupos_playoff, 2)).' equipos a la siguiente ronda.';
    }

    /**
     * Sugerencia: que a la siguiente ronda llegue un número par que complete el cuadro (8, 4 o 2 equipos).
     * Los equipos que ya salieron por no presentaciones se descuentan primero y se suman a los eliminados.
     */
    private function recomendar(int $total, int $yaEliminados = 0): array
    {
        $base = $this->recomendarBase(max(0, $total - $yaEliminados));
        $base['eliminados'] += $yaEliminados;

        return $base;
    }

    /**
     * Regla: a la siguiente ronda llega un cuadro completo (2, 4, 8, 16...). Se eliminan como máximo 2 equipos;
     * si sobran más, esos equipos juegan un play off por parejas.
     */
    private function recomendarBase(int $total): array
    {
        if ($total < 2) {
            return ['directos' => $total, 'playoff' => 0, 'eliminados' => 0];
        }

        if ($total >= 9) {
            // Cuadro de 8 (o de 16 si hay muchísimos equipos).
            $ronda = 8;
            while ($total - 2 > 2 * $ronda) {
                $ronda *= 2;
            }

            $eliminados = min(2, max(0, $total - intdiv(3 * $ronda, 2)));
            $playoff = 2 * ($total - $eliminados - $ronda);

            return ['directos' => 2 * $ronda - $total + $eliminados, 'playoff' => $playoff, 'eliminados' => $eliminados];
        }

        // 8 equipos o menos: el cuadro más grande que quepa (8, 4 o 2).
        $ronda = 2;
        while ($ronda * 2 <= $total) {
            $ronda *= 2;
        }

        $sobran = $total - $ronda;
        $eliminados = min(2, $sobran);
        $parejas = $sobran - $eliminados; // cada pareja de play off deja pasar a uno

        return ['directos' => $ronda - $parejas, 'playoff' => 2 * $parejas, 'eliminados' => $eliminados];
    }
}
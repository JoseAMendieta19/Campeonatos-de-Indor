<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    public function edit(Request $request, Equipo $equipo)
    {
        $campeonato = $equipo->campeonato;
        $estado = $this->estado($request);

        return view('admin.inscripciones.editar', compact('campeonato', 'equipo', 'estado'));
    }

    public function update(Request $request, Equipo $equipo)
    {
        $costo = round((float) $equipo->valor_inscripcion, 2);

        if ($request->boolean('pagar_todo')) {
            $pagado = $costo;
        } else {
            $datos = $request->validate([
                'valor_pagado' => ['required', 'numeric', 'min:0', 'max:'.number_format($costo, 2, '.', '')],
            ], [
                'valor_pagado.required' => 'Escribe cuánto ha pagado el equipo.',
                'valor_pagado.numeric' => 'Lo pagado debe ser un número.',
                'valor_pagado.min' => 'Lo pagado no puede ser negativo.',
                'valor_pagado.max' => 'El equipo no puede pagar más de lo que cuesta la inscripción ($'.number_format($costo, 2).').',
            ]);

            $pagado = round((float) $datos['valor_pagado'], 2);
        }

        $equipo->update([
            'valor_pagado' => $pagado,
            'inscripcion_pagada' => $pagado >= $costo,
        ]);

        $mensaje = $pagado >= $costo
            ? $equipo->nombre.' quedó con la inscripción cancelada.'
            : 'Pago registrado. '.$equipo->nombre.' todavía debe $'.number_format($costo - $pagado, 2).'.';

        return redirect()->route('admin.tarjetas.index', [
            'campeonato' => $equipo->campeonato,
            'seccion' => 'inscripciones',
            'estado' => $this->estado($request),
        ])->with('ok', $mensaje);
    }

    private function estado(Request $request): string
    {
        return $request->input('estado') === 'canceladas' ? 'canceladas' : 'pendientes';
    }
}
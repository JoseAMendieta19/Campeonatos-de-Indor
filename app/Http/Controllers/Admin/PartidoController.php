<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partido;
use App\Services\AsignadorHorarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PartidoController extends Controller
{
    public function edit(Partido $partido)
    {
        if ($bloqueo = $this->bloqueoJugado($partido)) {
            return $bloqueo;
        }

        $partido->load('local', 'visitante', 'fecha.fase.campeonato');
        $fecha = $partido->fecha;
        $campeonato = $fecha->fase->campeonato;

        return view('admin.partidos.editar', compact('partido', 'fecha', 'campeonato'));
    }

    public function update(Request $request, Partido $partido)
    {
        if ($bloqueo = $this->bloqueoJugado($partido)) {
            return $bloqueo;
        }

        $campeonato = $partido->fecha->fase->campeonato;

        $validador = Validator::make($request->all(), [
            'dia' => ['nullable', 'date', 'required_with:hora'],
            'hora' => ['nullable', 'date_format:H:i', 'required_with:dia'],
        ], [
            'dia.date' => 'El día no es válido.',
            'dia.required_with' => 'Si pones la hora, pon también el día.',
            'hora.date_format' => 'La hora no es válida.',
            'hora.required_with' => 'Si pones el día, pon también la hora.',
        ]);

        $validador->after(function ($v) use ($request, $partido, $campeonato) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $dia = $request->input('dia');
            $hora = $request->input('hora');

            if ($dia && $hora && AsignadorHorarios::choca($dia, $hora, $campeonato->duracion_partido, $campeonato->id, $partido->id)) {
                $v->errors()->add('hora', 'Ese horario choca con otro partido de ese día.');
            }
        });

        $datos = $validador->validate();
        $dia = $datos['dia'] ?? null;
        $hora = $datos['hora'] ?? null;

        // Sin día y hora = quitar el horario.
        if (! $dia || ! $hora) {
            return $this->quitar($partido);
        }

        $cambio = ['dia' => $dia, 'hora' => $hora];
        $mensaje = 'Horario guardado.';

        // Si cambió de día, deja de estar publicado hasta que lo vuelvas a publicar.
        if ($partido->publicado && $partido->dia?->format('Y-m-d') !== $dia) {
            $cambio['publicado'] = false;
            $mensaje .= ' Como cambió de día, quedó sin publicar: vuelve a publicarlo en "Por días".';
        }

        $partido->update($cambio);

        return redirect()->route('admin.fechas.show', $partido->fecha)->with('ok', $mensaje);
    }

    public function quitarHorario(Partido $partido)
    {
        if ($bloqueo = $this->bloqueoJugado($partido)) {
            return $bloqueo;
        }

        return $this->quitar($partido);
    }

    private function quitar(Partido $partido)
    {
        $partido->update(['dia' => null, 'hora' => null, 'publicado' => false]);

        return redirect()->route('admin.fechas.show', $partido->fecha)->with('ok', 'Horario quitado.');
    }

    private function bloqueoJugado(Partido $partido)
    {
        if ($partido->yaSeJugo()) {
            return redirect()->route('admin.fechas.show', $partido->fecha)
                ->with('error', 'Ese partido ya tiene resultado: su horario no se puede cambiar.');
        }

        return null;
    }
}
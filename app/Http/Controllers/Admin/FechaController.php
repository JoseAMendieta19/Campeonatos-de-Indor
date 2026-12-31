<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fecha;
use App\Services\AsignadorHorarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use RuntimeException;

class FechaController extends Controller
{
    public function show(Fecha $fecha)
    {
        $campeonato = $fecha->fase->campeonato;

        $partidos = $fecha->partidos()->with('local', 'visitante')->orderBy('id')->get();

        // Solo los que todavía no tienen horario y no se han jugado.
        $pendientes = $partidos
            ->filter(fn ($p) => (! $p->dia || ! $p->hora) && ! $p->yaSeJugo())
            ->values();

        $ordenados = $partidos
            ->sortBy(fn ($p) => ($p->dia?->format('Y-m-d') ?? '9999-99-99').' '.($p->hora ?? '99:99'))
            ->values();

        return view('admin.fechas.show', compact('fecha', 'campeonato', 'ordenados', 'pendientes'));
    }

    public function programar(Request $request, Fecha $fecha)
    {
        $datos = $request->validate([
            'partidos' => ['required', 'array', 'min:1'],
            'partidos.*' => ['integer', Rule::exists('partidos', 'id')->where('fecha_id', $fecha->id)],
            'dia' => ['required', 'date'],
            'hora' => ['required', 'date_format:H:i'],
            'duracion' => ['required', 'integer', 'min:10', 'max:90'],
        ], [
            'partidos.required' => 'Marca al menos un partido.',
            'partidos.min' => 'Marca al menos un partido.',
            'dia.required' => 'Elige el día.',
            'dia.date' => 'El día no es válido.',
            'hora.required' => 'Elige la hora del primer partido.',
            'hora.date_format' => 'La hora no es válida.',
            'duracion.required' => 'Escribe la duración de cada partido.',
            'duracion.min' => 'La duración mínima es de 10 minutos.',
            'duracion.max' => 'La duración máxima es de 90 minutos.',
        ]);

        $campeonato = $fecha->fase->campeonato;

        // Los partidos ya jugados nunca se reprograman.
        $partidos = $fecha->partidos()
            ->whereIn('id', $datos['partidos'])
            ->whereNull('goles_local')
            ->orderBy('id')
            ->get();

        if ($partidos->isEmpty()) {
            return back()->withInput()->with('error', 'Esos partidos ya se jugaron y no se pueden reprogramar.');
        }

        try {
            $horas = AsignadorHorarios::asignar($partidos, $datos['dia'], $datos['hora'], (int) $datos['duracion'], $campeonato->id);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        DB::transaction(function () use ($partidos, $datos, $horas) {
            foreach ($partidos as $partido) {
                $partido->update(['dia' => $datos['dia'], 'hora' => $horas[$partido->id]]);
            }
        });

        return redirect()->route('admin.fechas.show', $fecha)->with('ok', 'Horarios asignados.');
    }

    public function limpiar(Fecha $fecha)
    {
        $fecha->partidos()->whereNull('goles_local')->update(['dia' => null, 'hora' => null, 'publicado' => false]);

        return redirect()->route('admin.fechas.show', $fecha)->with('ok', 'Horarios borrados. Los partidos ya jugados no se tocaron.');
    }
}
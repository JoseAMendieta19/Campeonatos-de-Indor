<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Fecha;
use App\Models\Partido;
use App\Services\AsignadorHorarios;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PartidoController extends Controller
{
    public function create(Fecha $fecha)
    {
        return view('admin.partidos.crear', $this->datosFormulario($fecha, new Partido()));
    }

    public function store(Request $request, Fecha $fecha)
    {
        $datos = $this->validar($request, $fecha);

        $fecha->partidos()->create($datos);

        return redirect()->route('admin.fechas.show', $fecha)->with('ok', 'Partido agregado.');
    }

    public function edit(Partido $partido)
    {
        if ($partido->yaSeJugo()) {
            return redirect()->route('admin.fechas.show', $partido->fecha)
                ->with('error', 'Ese partido ya tiene resultado y no se puede editar aquí.');
        }

        return view('admin.partidos.editar', $this->datosFormulario($partido->fecha, $partido));
    }

    public function update(Request $request, Partido $partido)
    {
        if ($partido->yaSeJugo()) {
            return redirect()->route('admin.fechas.show', $partido->fecha)
                ->with('error', 'Ese partido ya tiene resultado y no se puede editar aquí.');
        }

        $datos = $this->validar($request, $partido->fecha, $partido);

        $partido->update($datos);

        return redirect()->route('admin.fechas.show', $partido->fecha)->with('ok', 'Partido actualizado.');
    }

    public function destroy(Partido $partido)
    {
        $fecha = $partido->fecha;

        if ($partido->yaSeJugo()) {
            return redirect()->route('admin.fechas.show', $fecha)
                ->with('error', 'Ese partido ya tiene resultado y no se puede quitar.');
        }

        $partido->delete();

        return redirect()->route('admin.fechas.show', $fecha)->with('ok', 'Partido quitado.');
    }

    private function datosFormulario(Fecha $fecha, Partido $partido): array
    {
        $campeonato = $fecha->fase->campeonato;
        $equipos = $campeonato->equipos()->orderBy('nombre')->get();

        $ocupados = Partido::where('fecha_id', $fecha->id)
            ->when($partido->exists, fn ($q) => $q->where('id', '!=', $partido->id))
            ->get(['local_id', 'visitante_id']);

        $idsOcupados = $ocupados->pluck('local_id')->merge($ocupados->pluck('visitante_id'));
        $libres = $equipos->whereNotIn('id', $idsOcupados)->pluck('nombre')->implode(', ');

        return compact('fecha', 'campeonato', 'partido', 'equipos', 'libres');
    }

    private function validar(Request $request, Fecha $fecha, ?Partido $partido = null): array
    {
        $campeonato = $fecha->fase->campeonato;
        $existeEquipo = fn () => Rule::exists('equipos', 'id')->where('campeonato_id', $campeonato->id);

        $validador = Validator::make($request->all(), [
            'local_id' => ['required', $existeEquipo()],
            'visitante_id' => ['required', 'different:local_id', $existeEquipo()],
            'dia' => ['nullable', 'date', 'required_with:hora'],
            'hora' => ['nullable', 'date_format:H:i', 'required_with:dia'],
        ], [
            'local_id.required' => 'Elige el primer equipo.',
            'local_id.exists' => 'Ese equipo no es de este campeonato.',
            'visitante_id.required' => 'Elige el segundo equipo.',
            'visitante_id.different' => 'Un equipo no puede jugar contra sí mismo.',
            'visitante_id.exists' => 'Ese equipo no es de este campeonato.',
            'dia.date' => 'El día no es válido.',
            'dia.required_with' => 'Si pones la hora, pon también el día.',
            'hora.date_format' => 'La hora no es válida.',
            'hora.required_with' => 'Si pones el día, pon también la hora.',
        ]);

        $validador->after(function ($v) use ($request, $fecha, $partido, $campeonato) {
            if ($v->errors()->isNotEmpty()) {
                return;
            }

            $local = (int) $request->input('local_id');
            $visitante = (int) $request->input('visitante_id');

            // 1. Un equipo no puede jugar dos veces en la misma fecha.
            $yaJuegaEnFecha = Partido::where('fecha_id', $fecha->id)
                ->when($partido, fn ($q) => $q->where('id', '!=', $partido->id))
                ->where(fn ($q) => $q->whereIn('local_id', [$local, $visitante])->orWhereIn('visitante_id', [$local, $visitante]))
                ->exists();

            if ($yaJuegaEnFecha) {
                $v->errors()->add('local_id', 'Uno de esos equipos ya juega en esta fecha.');
            }

            // 2. En la primera fase, dos equipos no se enfrentan dos veces.
            if ($fecha->fase->tipo === 'liga') {
                $cruceRepetido = Partido::whereHas('fecha', fn ($q) => $q->where('fase_id', $fecha->fase_id))
                    ->when($partido, fn ($q) => $q->where('id', '!=', $partido->id))
                    ->where(fn ($q) => $q
                        ->where(fn ($w) => $w->where('local_id', $local)->where('visitante_id', $visitante))
                        ->orWhere(fn ($w) => $w->where('local_id', $visitante)->where('visitante_id', $local)))
                    ->exists();

                if ($cruceRepetido) {
                    $v->errors()->add('visitante_id', 'Esos dos equipos ya se enfrentan en otra fecha de esta fase.');
                }
            }

            // 3. Un partido no puede chocar en horario con otro.
            $dia = $request->input('dia');
            $hora = $request->input('hora');

            if ($dia && $hora && AsignadorHorarios::choca($dia, $hora, $campeonato->duracion_partido, $campeonato->id, $partido?->id)) {
                $v->errors()->add('hora', 'Ese horario choca con otro partido de ese día.');
            }
        });

        return $validador->validate();
    }
}
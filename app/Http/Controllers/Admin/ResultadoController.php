<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResultadoController extends Controller
{
    public function edit(Partido $partido)
    {
        $partido->load('local.jugadores', 'visitante.jugadores', 'fecha.fase');

        $golesPorJugador = $partido->goles()->get()->countBy('jugador_id');

        $jugadoresLocal = $partido->local->jugadores->sortBy('apellidos')->values();
        $jugadoresVisitante = $partido->visitante->jugadores->sortBy('apellidos')->values();

        // Si ya hay marcador, los autogoles son lo que sobra después de contar los goles de los jugadores.
        $autogoles = function ($jugadores, $marcador) use ($golesPorJugador) {
            if ($marcador === null) {
                return 0;
            }

            return max(0, $marcador - $jugadores->sum(fn ($j) => $golesPorJugador[$j->id] ?? 0));
        };

        $bloques = [
            [
                'equipo' => $partido->local,
                'jugadores' => $jugadoresLocal,
                'campo' => 'autogoles_local',
                'autogoles' => $autogoles($jugadoresLocal, $partido->goles_local),
            ],
            [
                'equipo' => $partido->visitante,
                'jugadores' => $jugadoresVisitante,
                'campo' => 'autogoles_visitante',
                'autogoles' => $autogoles($jugadoresVisitante, $partido->goles_visitante),
            ],
        ];

        return view('admin.resultados.editar', compact('partido', 'bloques', 'golesPorJugador'));
    }

    public function update(Request $request, Partido $partido)
    {
        $request->validate([
            'goles.*' => ['nullable', 'integer', 'min:0', 'max:20'],
            'autogoles_local' => ['nullable', 'integer', 'min:0', 'max:10'],
            'autogoles_visitante' => ['nullable', 'integer', 'min:0', 'max:10'],
        ], [
            'goles.*.integer' => 'Los goles deben ser números enteros.',
            'goles.*.min' => 'Los goles no pueden ser negativos.',
            'goles.*.max' => 'Un jugador no puede tener más de 20 goles.',
            'autogoles_local.integer' => 'Los autogoles deben ser números enteros.',
            'autogoles_local.min' => 'Los autogoles no pueden ser negativos.',
            'autogoles_visitante.integer' => 'Los autogoles deben ser números enteros.',
            'autogoles_visitante.min' => 'Los autogoles no pueden ser negativos.',
        ]);

        $idsLocal = $partido->local->jugadores()->pluck('id')->all();
        $idsVisitante = $partido->visitante->jugadores()->pluck('id')->all();

        // Solo se aceptan goles de jugadores de estos dos equipos y mayores que cero.
        $goles = collect($request->input('goles', []))
            ->only(array_merge($idsLocal, $idsVisitante))
            ->map(fn ($n) => (int) $n)
            ->filter(fn ($n) => $n > 0);

        $golesLocal = $goles->only($idsLocal)->sum() + (int) $request->input('autogoles_local', 0);
        $golesVisitante = $goles->only($idsVisitante)->sum() + (int) $request->input('autogoles_visitante', 0);

        DB::transaction(function () use ($partido, $goles, $golesLocal, $golesVisitante) {
            $partido->goles()->delete();

            foreach ($goles as $jugadorId => $cantidad) {
                for ($i = 0; $i < $cantidad; $i++) {
                    $partido->goles()->create(['jugador_id' => $jugadorId]);
                }
            }

            $partido->update([
                'goles_local' => $golesLocal,
                'goles_visitante' => $golesVisitante,
                'estado' => 'jugado',
            ]);
        });

        return $this->volver($partido)->with('ok', "Resultado guardado: {$golesLocal} - {$golesVisitante}.");
    }

    public function destroy(Partido $partido)
    {
        DB::transaction(function () use ($partido) {
            $partido->goles()->delete();
            $partido->update(['goles_local' => null, 'goles_visitante' => null, 'estado' => 'programado']);
        });

        return $this->volver($partido)->with('ok', 'Resultado borrado.');
    }

    private function volver(Partido $partido)
    {
        $fecha = $partido->fecha;

        return $partido->dia
            ? redirect()->route('admin.dias.index', $fecha->fase->campeonato)
            : redirect()->route('admin.fechas.show', $fecha);
    }
}
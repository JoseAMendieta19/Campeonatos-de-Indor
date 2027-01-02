<?php

namespace App\Http\Controllers\Publico;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Fase;
use App\Models\Llave;
use App\Models\Partido;
use App\Services\Estadisticas;
use App\Services\Llaves;
use Illuminate\Http\Request;

class PartidoPublicoController extends Controller
{
    public function partido(Campeonato $campeonato, Partido $partido)
    {
        $partido->load('fecha.fase', 'local', 'visitante');

        abort_unless($partido->publicado && $partido->fecha->fase->campeonato_id === $campeonato->id, 404);

        $noPresentacion = $partido->estado === 'no_presentacion';
        $jugado = $partido->yaSeJugo();

        $ausente = null;
        if ($noPresentacion) {
            $ausente = $partido->equipo_ausente_id === $partido->local_id ? $partido->local : $partido->visitante;
        }

        // Solo datos públicos: nunca se pasan valores ni pagos de las tarjetas.
        $lados = [];

        if ($jugado && ! $noPresentacion) {
            $porJugador = $partido->goles()->with('jugador')->get()
                ->groupBy('jugador_id')
                ->map(fn ($g) => ['jugador' => $g->first()->jugador, 'cantidad' => $g->count()])
                ->values();

            $tarjetas = $partido->tarjetas()->with('jugador')->get()
                ->groupBy('jugador_id')
                ->map(fn ($t) => [
                    'jugador' => $t->first()->jugador,
                    'amarillas' => $t->where('tipo', 'amarilla')->count(),
                    'roja' => $t->contains('tipo', 'roja'),
                ])
                ->values();

            foreach ([[$partido->local, $partido->goles_local], [$partido->visitante, $partido->goles_visitante]] as [$equipo, $marcador]) {
                $goles = $porJugador
                    ->filter(fn ($g) => $g['jugador']->equipo_id === $equipo->id)
                    ->sort(fn ($a, $b) => [$b['cantidad'], $a['jugador']->apellidos] <=> [$a['cantidad'], $b['jugador']->apellidos])
                    ->values();

                $lados[] = [
                    'equipo' => $equipo,
                    'marcador' => (int) $marcador,
                    'goles' => $goles,
                    'autogoles' => max(0, (int) $marcador - $goles->sum('cantidad')),
                    'tarjetas' => $tarjetas
                        ->filter(fn ($t) => $t['jugador']->equipo_id === $equipo->id)
                        ->sortBy(fn ($t) => $t['jugador']->apellidos)
                        ->values(),
                ];
            }
        }

        $llave = $partido->llave_id ? Llave::with('equipoA', 'equipoB', 'ganador')->find($partido->llave_id) : null;
        $resumen = $llave ? Llaves::resumen($llave) : null;

        return view('publico.partido', compact(
            'campeonato', 'partido', 'noPresentacion', 'jugado', 'ausente', 'lados', 'llave', 'resumen'
        ));
    }

    public function llaves(Request $request, Campeonato $campeonato)
    {
        $disponible = $campeonato->estado !== 'primera_fase';

        $bloques = collect();
        $campeon = null;
        $terceroGanador = null;
        $directos = collect();
        $playoff = collect();
        $actual = null;

        if ($disponible) {
            $fases = Fase::where('campeonato_id', $campeonato->id)
                ->where('tipo', 'eliminatoria')
                ->orderBy('orden')->orderBy('id')
                ->get();

            $bloques = $fases->map(function ($fase) {
                $llaves = Llave::where('fase_id', $fase->id)
                    ->with('equipoA', 'equipoB', 'ganador', 'partidos.fecha', 'partidos.local', 'partidos.visitante')
                    ->orderBy('posicion')
                    ->get();

                return [
                    'fase' => $fase,
                    'llaves' => $llaves,
                    'resumenes' => $llaves->mapWithKeys(fn ($l) => [$l->id => Llaves::resumen($l)]),
                ];
            });

            $final = $bloques->first(fn ($b) => $b['fase']->nombre === 'Final');
            $tercero = $bloques->first(fn ($b) => $b['fase']->nombre === 'Tercer puesto');

            $campeon = $final ? $final['llaves']->first()?->ganador : null;
            $terceroGanador = $tercero ? $tercero['llaves']->first()?->ganador : null;

            if ($bloques->isNotEmpty()) {
                $pedida = (int) $request->query('ronda');

                $actual = $bloques->first(fn ($b) => $b['fase']->id === $pedida);

                if (! $actual) {
                    $actual = $bloques->first(fn ($b) => $b['llaves']->whereNull('ganador_id')->isNotEmpty())
                        ?? $bloques->first(fn ($b) => $b['fase']->nombre === 'Final')
                        ?? $bloques->last();
                }
            }

            if ($bloques->isEmpty()) {
                $tabla = Estadisticas::tabla($campeonato)->values();
                $directos = $tabla->filter(fn ($f) => $f['zona'] === 'directo')->pluck('equipo')->values();
                $playoff = $tabla->filter(fn ($f) => $f['zona'] === 'playoff')->pluck('equipo')->values();
            }
        }

        return view('publico.llaves', compact(
            'campeonato', 'disponible', 'bloques', 'campeon', 'terceroGanador', 'directos', 'playoff','actual'
        ));
    }
}
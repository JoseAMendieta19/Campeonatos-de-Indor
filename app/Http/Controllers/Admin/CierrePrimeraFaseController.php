<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Partido;
use App\Services\Estadisticas;

class CierrePrimeraFaseController extends Controller
{
    public function show(Campeonato $campeonato)
    {
        $revision = $this->revisar($campeonato);
        $filas = Estadisticas::tabla($campeonato);

        return view('admin.cierre.mostrar', compact('campeonato', 'revision', 'filas'));
    }

    public function store(Campeonato $campeonato)
    {
        if ($campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase ya está cerrada.');
        }

        if ($this->revisar($campeonato)['problemas'] > 0) {
            return back()->with('error', 'Todavía no se puede cerrar: revisa la lista.');
        }

        $campeonato->estado = 'primera_fase_cerrada';
        $campeonato->save();

        return redirect()->route('admin.cierre.show', $campeonato)
            ->with('ok', 'Primera fase cerrada. El sorteo del play off ya está habilitado.');
    }

    public function destroy(Campeonato $campeonato)
    {
        if ($campeonato->estado !== 'primera_fase_cerrada') {
            return back()->with('error', 'La primera fase no está cerrada, o ya empezó una fase siguiente y no se puede reabrir.');
        }

        $campeonato->estado = 'primera_fase';
        $campeonato->save();

        return redirect()->route('admin.cierre.show', $campeonato)->with('ok', 'Primera fase reabierta.');
    }

    /**
     * Lista de revisión para poder cerrar la primera fase.
     */
    private function revisar(Campeonato $campeonato): array
    {
        $n = $campeonato->equipos()->count();
        $esperados = intdiv($n * ($n - 1), 2);

        $fase = $campeonato->fases()->where('tipo', 'liga')->first();

        $partidos = $fase
            ? Partido::whereHas('fecha', fn ($q) => $q->where('fase_id', $fase->id))->get(['id', 'goles_local', 'estado'])
            : collect();

        $total = $partidos->count();
        $pendientes = $partidos->filter(fn ($p) => ! $p->yaSeJugo())->count();

        // Empates totales entre dos equipos que quedarían en zonas distintas.
        $filas = Estadisticas::tabla($campeonato)->values();
        $empatesEnLimite = 0;

        for ($i = 0; $i < $filas->count() - 1; $i++) {
            $a = $filas[$i];
            $b = $filas[$i + 1];

            if ($a['zona'] !== null && $a['zona'] !== $b['zona']
                && ! $a['equipo']->eliminado && ! $b['equipo']->eliminado
                && $a['pts'] === $b['pts'] && $a['dg'] === $b['dg'] && $a['gf'] === $b['gf']
                && $a['equipo']->desempate === $b['equipo']->desempate) {
                $empatesEnLimite++;
            }
        }

        $sumaCupos = ($campeonato->cupos_directos ?? 0) + ($campeonato->cupos_playoff ?? 0) + ($campeonato->cupos_eliminados ?? 0);

        $items = [
            [
                'texto' => 'Calendario completo',
                'ok' => $n >= 2 && $total === $esperados,
                'detalle' => "Hay {$total} partidos y deberían ser {$esperados} (ronda única con {$n} equipos).",
            ],
            [
                'texto' => 'Todos los partidos jugados',
                'ok' => $total > 0 && $pendientes === 0,
                'detalle' => $pendientes === 0 ? 'No hay partidos pendientes.' : "Faltan {$pendientes} partido(s) por jugar o marcar.",
            ],
            [
                'texto' => 'Cupos definidos',
                'ok' => $campeonato->cupos_directos !== null && $sumaCupos === $n,
                'detalle' => $campeonato->cupos_directos === null
                    ? 'Todavía no definiste los cupos.'
                    : "Los cupos suman {$sumaCupos} y hay {$n} equipos.",
            ],
            [
                'texto' => 'Sin empates sin resolver entre zonas',
                'ok' => $empatesEnLimite === 0,
                'detalle' => $empatesEnLimite === 0
                    ? 'Ningún empate total cambia la zona de un equipo.'
                    : "Hay {$empatesEnLimite} empate(s) total(es) entre zonas: resuélvelos en la pantalla de Tabla (desempate).",
            ],
        ];

        return [
            'items' => $items,
            'problemas' => collect($items)->where('ok', false)->count(),
        ];
    }
}
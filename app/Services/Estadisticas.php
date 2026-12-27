<?php

namespace App\Services;

use App\Models\Campeonato;
use App\Models\Jugador;
use App\Models\Partido;
use Illuminate\Support\Collection;

class Estadisticas
{
    /**
     * Tabla de posiciones de la primera fase.
     */
    public static function tabla(Campeonato $campeonato): Collection
    {
        $filas = $campeonato->equipos()->get()->mapWithKeys(fn ($equipo) => [
            $equipo->id => [
                'equipo' => $equipo,
                'pj' => 0, 'g' => 0, 'e' => 0, 'p' => 0,
                'gf' => 0, 'gc' => 0, 'dg' => 0, 'pts' => 0,
                'empatado' => false,
            ],
        ])->all();

        $fase = $campeonato->fases()->where('tipo', 'liga')->first();

        if ($fase) {
            $partidos = Partido::whereHas('fecha', fn ($q) => $q->where('fase_id', $fase->id))
                ->whereNotNull('goles_local')
                ->get(['local_id', 'visitante_id', 'goles_local', 'goles_visitante']);

            foreach ($partidos as $partido) {
                $lados = [
                    [$partido->local_id, $partido->goles_local, $partido->goles_visitante],
                    [$partido->visitante_id, $partido->goles_visitante, $partido->goles_local],
                ];

                foreach ($lados as [$id, $favor, $contra]) {
                    if (! isset($filas[$id])) {
                        continue;
                    }

                    $filas[$id]['pj']++;
                    $filas[$id]['gf'] += $favor;
                    $filas[$id]['gc'] += $contra;

                    if ($favor > $contra) {
                        $filas[$id]['g']++;
                        $filas[$id]['pts'] += 3;
                    } elseif ($favor === $contra) {
                        $filas[$id]['e']++;
                        $filas[$id]['pts'] += 1;
                    } else {
                        $filas[$id]['p']++;
                    }
                }
            }
        }

        $lista = collect($filas)
            ->map(function ($fila) {
                $fila['dg'] = $fila['gf'] - $fila['gc'];

                return $fila;
            })
                        ->sort(fn ($a, $b) => [
                (int) $a['equipo']->eliminado, $b['pts'], $b['dg'], $b['gf'], $a['equipo']->desempate ?? 9999, mb_strtolower($a['equipo']->nombre),
            ] <=> [
                (int) $b['equipo']->eliminado, $a['pts'], $a['dg'], $a['gf'], $b['equipo']->desempate ?? 9999, mb_strtolower($b['equipo']->nombre),
            ])
            ->values()
            ->all();

        // Marcamos los empates que ningún criterio resuelve.
        for ($i = 0; $i < count($lista) - 1; $i++) {
            $a = $lista[$i];
            $b = $lista[$i + 1];

            if (! $a['equipo']->eliminado && ! $b['equipo']->eliminado
                && $a['pj'] > 0 && $b['pj'] > 0
                && $a['pts'] === $b['pts'] && $a['dg'] === $b['dg'] && $a['gf'] === $b['gf']
                && $a['equipo']->desempate === $b['equipo']->desempate) {
                $lista[$i]['empatado'] = true;
                $lista[$i + 1]['empatado'] = true;
            }
        }
                // Zona de cada equipo según los cupos del campeonato (si ya se definieron).
        foreach ($lista as $i => $fila) {
            $lista[$i]['zona'] = null;

            if ($campeonato->cupos_directos !== null) {
                $directos = $campeonato->cupos_directos;
                $playoff = $campeonato->cupos_playoff ?? 0;

                $lista[$i]['zona'] = $i < $directos
                    ? 'directo'
                    : ($i < $directos + $playoff ? 'playoff' : 'eliminado');
            }
        }

        return collect($lista);
    }

    /**
     * Goleadores de todo el campeonato (los autogoles no cuentan).
     */
    public static function goleadores(Campeonato $campeonato, int $limite = 30): Collection
    {
        $jugadores = Jugador::whereHas('equipo', fn ($q) => $q->where('campeonato_id', $campeonato->id))
            ->whereHas('goles')
            ->with('equipo')
            ->withCount('goles')
            ->orderByDesc('goles_count')
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->limit($limite)
            ->get();

        $posicion = 0;
        $anterior = null;

        return $jugadores->map(function ($jugador, $i) use (&$posicion, &$anterior) {
            if ($jugador->goles_count !== $anterior) {
                $posicion = $i + 1;
                $anterior = $jugador->goles_count;
            }

            return ['pos' => $posicion, 'jugador' => $jugador, 'goles' => $jugador->goles_count];
        });
    }
}
<?php

namespace App\Services;

use App\Models\Campeonato;
use App\Models\Fase;
use App\Models\Fecha;
use App\Models\Llave;
use App\Models\Partido;

class ConstructorRondas
{
    public static function nombre(int $equipos): string
    {
        return match ($equipos) {
            2 => 'Final',
            4 => 'Semifinales',
            8 => 'Cuartos de final',
            16 => 'Octavos de final',
            default => "Ronda de {$equipos}",
        };
    }

    public static function slug(string $nombre): string
    {
        return match ($nombre) {
            'Play off' => 'playoff',
            'Cuartos de final' => 'cuartos',
            'Semifinales' => 'semifinal',
            'Final' => 'final',
            'Octavos de final' => 'octavos',
            default => 'ronda_'.preg_replace('/\D/', '', $nombre),
        };
    }

    /**
     * Crea una ronda con sus fechas, llaves y partidos.
     * Cada pareja es [local en la ida (o único), local en la vuelta].
     */
    public static function crear(Campeonato $campeonato, string $nombre, int $orden, bool $idaVuelta, array $pares): Fase
    {
        $fase = Fase::forceCreate([
            'campeonato_id' => $campeonato->id,
            'nombre' => $nombre,
            'tipo' => 'eliminatoria',
            'orden' => $orden,
            'ida_vuelta' => $idaVuelta,
        ]);

        $ida = Fecha::forceCreate([
            'fase_id' => $fase->id,
            'numero' => 1,
            'etiqueta' => $idaVuelta ? "{$nombre} · Ida" : $nombre,
        ]);

        $vuelta = $idaVuelta
            ? Fecha::forceCreate(['fase_id' => $fase->id, 'numero' => 2, 'etiqueta' => "{$nombre} · Vuelta"])
            : null;

        foreach ($pares as $i => [$a, $b]) {
            $llave = Llave::forceCreate([
                'fase_id' => $fase->id,
                'posicion' => $i + 1,
                'equipo_a_id' => $a,
                'equipo_b_id' => $b,
            ]);

            Partido::forceCreate([
                'fecha_id' => $ida->id, 'llave_id' => $llave->id,
                'local_id' => $a, 'visitante_id' => $b,
                'estado' => 'programado', 'publicado' => false,
            ]);

            if ($vuelta) {
                Partido::forceCreate([
                    'fecha_id' => $vuelta->id, 'llave_id' => $llave->id,
                    'local_id' => $b, 'visitante_id' => $a,
                    'estado' => 'programado', 'publicado' => false,
                ]);
            }
        }

        return $fase;
    }
}
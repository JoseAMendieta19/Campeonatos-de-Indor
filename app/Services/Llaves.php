<?php

namespace App\Services;

use App\Models\Llave;
use App\Models\Fase;

class Llaves
{
    /**
     * Global de una llave (suma de ida y vuelta). Solo es "completo" si los dos partidos ya se jugaron.
     */
    public static function resumen(Llave $llave): array
    {
        $llave->loadMissing('fase');
        $esperados = $llave->fase->ida_vuelta ? 2 : 1;

        $partidos = $llave->partidos()->get();
        $completo = $partidos->count() >= $esperados && $partidos->every(fn ($p) => $p->yaSeJugo());

        $a = 0;
        $b = 0;

        if ($completo) {
            foreach ($partidos as $partido) {
                if ($partido->local_id === $llave->equipo_a_id) {
                    $a += (int) $partido->goles_local;
                    $b += (int) $partido->goles_visitante;
                } else {
                    $a += (int) $partido->goles_visitante;
                    $b += (int) $partido->goles_local;
                }
            }
        }

        return ['completo' => $completo, 'a' => $a, 'b' => $b, 'empatado' => $completo && $a === $b];
    }

    /**
     * Recalcula ganador y penales después de cambiar un resultado. Devuelve un texto para avisar al administrador.
     */
        public static function actualizar(Llave $llave): string
    {
        $llave->loadMissing('equipoA', 'equipoB');
        $r = self::resumen($llave);

        if (! $r['completo']) {
            $llave->ganador_id = null;
            $llave->penales_a = null;
            $llave->penales_b = null;
            $llave->save();

            return '';
        }

        $etiqueta = $llave->fase->ida_vuelta ? 'Global' : 'Resultado';

        if (! $r['empatado']) {
            $ganador = $r['a'] > $r['b'] ? $llave->equipoA : $llave->equipoB;

            $llave->ganador_id = $ganador->id;
            $llave->penales_a = null;
            $llave->penales_b = null;
            $llave->save();

            return " {$etiqueta} {$r['a']}-{$r['b']}: pasa {$ganador->nombre}.";
        }

        // Empatado: el ganador sale de los penales, si ya se registraron.
        if ($llave->penales_a !== null && $llave->penales_b !== null && $llave->penales_a !== $llave->penales_b) {
            $llave->ganador_id = $llave->penales_a > $llave->penales_b ? $llave->equipo_a_id : $llave->equipo_b_id;
            $llave->save();

            return " {$etiqueta} empatado {$r['a']}-{$r['b']}: los penales ya registrados definen al ganador.";
        }

        $llave->ganador_id = null;
        $llave->save();

        return " {$etiqueta} empatado {$r['a']}-{$r['b']}: registra los penales abajo.";
    }
    
    /**
     * ¿Ya existe una ronda posterior a esta? Si sí, sus resultados no deben cambiar.
     */
    public static function siguienteRondaArmada(Fase $fase): bool
    {
        return Fase::where('campeonato_id', $fase->campeonato_id)
            ->where('tipo', 'eliminatoria')
            ->where('orden', '>', $fase->orden)
            ->exists();
    }
}
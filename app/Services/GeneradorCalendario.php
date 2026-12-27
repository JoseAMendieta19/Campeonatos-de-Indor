<?php

namespace App\Services;

class GeneradorCalendario
{
    /**
     * Arma un "todos contra todos" de una vuelta (método del círculo).
     *
     * @param  int[]  $ids  Ids de los equipos.
     * @return array<int, array{partidos: array<int, array{0:int,1:int}>, descansa: int|null}>
     */
    public static function todosContraTodos(array $ids): array
    {
        $equipos = array_values($ids);

        // Con cantidad impar se agrega un "descanso" (null).
        if (count($equipos) % 2 === 1) {
            $equipos[] = null;
        }

        $n = count($equipos);
        $fechas = [];

        for ($ronda = 0; $ronda < $n - 1; $ronda++) {
            $partidos = [];
            $descansa = null;

            for ($i = 0; $i < $n / 2; $i++) {
                $a = $equipos[$i];
                $b = $equipos[$n - 1 - $i];

                if ($a === null) {
                    $descansa = $b;
                    continue;
                }
                if ($b === null) {
                    $descansa = $a;
                    continue;
                }

                $partidos[] = $ronda % 2 === 0 ? [$a, $b] : [$b, $a];
            }

            $fechas[] = ['partidos' => $partidos, 'descansa' => $descansa];

            // El primero queda fijo y los demás giran una posición.
            $ultimo = array_pop($equipos);
            array_splice($equipos, 1, 0, [$ultimo]);
        }

        return $fechas;
    }
}
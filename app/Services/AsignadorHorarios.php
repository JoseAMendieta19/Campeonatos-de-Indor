<?php

namespace App\Services;

use App\Models\Partido;
use Illuminate\Support\Collection;
use RuntimeException;

class AsignadorHorarios
{
    /**
     * Reparte los partidos en horarios seguidos, saltando las horas ya ocupadas ese día.
     *
     * @param  Collection<int, Partido>  $partidos
     * @return array<int, string> partido_id => 'HH:MM'
     */
    public static function asignar(Collection $partidos, string $dia, string $inicio, int $duracion, int $campeonatoId): array
    {
        $ids = $partidos->pluck('id')->all();

        $ocupadas = Partido::where('dia', $dia)
            ->whereNotNull('hora')
            ->whereNotIn('id', $ids)
            ->whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonatoId))
            ->pluck('hora')
            ->map(fn ($hora) => self::minutos($hora))
            ->all();

        $cursor = self::minutos($inicio);
        $resultado = [];

        foreach ($partidos as $partido) {
            // Si el horario choca con uno ya ocupado, saltamos al final de ese partido.
            do {
                $choca = false;
                foreach ($ocupadas as $ocupada) {
                    if (abs($cursor - $ocupada) < $duracion) {
                        $cursor = $ocupada + $duracion;
                        $choca = true;
                        break;
                    }
                }
            } while ($choca);

            if ($cursor + $duracion > 24 * 60) {
                throw new RuntimeException('Los partidos no caben ese día antes de medianoche. Elige una hora de inicio más temprano o menos partidos.');
            }

            $resultado[$partido->id] = self::formato($cursor);
            $ocupadas[] = $cursor;
            $cursor += $duracion;
        }

        return $resultado;
    }

    public static function choca(string $dia, string $hora, int $duracion, int $campeonatoId, ?int $excluirId = null): bool
    {
        $minutos = self::minutos($hora);

        return Partido::where('dia', $dia)
            ->whereNotNull('hora')
            ->when($excluirId, fn ($q) => $q->where('id', '!=', $excluirId))
            ->whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonatoId))
            ->pluck('hora')
            ->contains(fn ($h) => abs(self::minutos($h) - $minutos) < $duracion);
    }

    private static function minutos(string $hora): int
    {
        [$h, $m] = explode(':', $hora);

        return ((int) $h) * 60 + (int) $m;
    }

    private static function formato(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }
}
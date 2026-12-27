<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Partido;
use App\Services\GeneradorCalendario;
use Illuminate\Support\Facades\DB;

class CalendarioController extends Controller
{
    public function index(Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->orderBy('nombre')->get();
        $fase = $campeonato->fases()->where('tipo', 'liga')->first();

        $fechas = collect();
        $descansan = collect();

        if ($fase) {
            $fechas = $fase->fechas()->with('partidos.local', 'partidos.visitante')->orderBy('numero')->get();

            $descansan = $fechas->mapWithKeys(function ($fecha) use ($equipos) {
                $juegan = $fecha->partidos->pluck('local_id')->merge($fecha->partidos->pluck('visitante_id'));

                return [$fecha->id => $equipos->whereNotIn('id', $juegan)->pluck('nombre')->implode(', ')];
            });
        }

        return view('admin.calendario.index', compact('campeonato', 'equipos', 'fase', 'fechas', 'descansan'));
    }

    public function generar(Campeonato $campeonato)
    {
        $ids = $campeonato->equipos()->pluck('id')->all();

        if (count($ids) < 3) {
            return back()->with('error', 'Necesitas al menos 3 equipos inscritos para generar el calendario.');
        }

        if ($campeonato->fases()->where('tipo', 'liga')->exists()) {
            return back()->with('error', 'Este campeonato ya tiene un calendario.');
        }

        DB::transaction(function () use ($campeonato, $ids) {
            shuffle($ids);

            $fase = $campeonato->fases()->create([
                'nombre' => 'Primera fase',
                'tipo' => 'liga',
                'orden' => 1,
                'ida_vuelta' => false,
            ]);

            foreach (GeneradorCalendario::todosContraTodos($ids) as $i => $datos) {
                $fecha = $fase->fechas()->create(['numero' => $i + 1]);

                foreach ($datos['partidos'] as [$local, $visitante]) {
                    $fecha->partidos()->create(['local_id' => $local, 'visitante_id' => $visitante]);
                }
            }
        });

        return redirect()->route('admin.calendario.index', $campeonato)->with('ok', 'Calendario generado.');
    }

    public function reiniciar(Campeonato $campeonato)
    {
        $fase = $campeonato->fases()->where('tipo', 'liga')->first();

        if (! $fase) {
            return back();
        }

        $hayJugados = Partido::whereHas('fecha', fn ($q) => $q->where('fase_id', $fase->id))
            ->where(fn ($q) => $q->whereNotNull('goles_local')->orWhere('estado', '!=', 'programado'))
            ->exists();

        if ($hayJugados) {
            return back()->with('error', 'No se puede borrar el calendario: ya hay partidos con resultado.');
        }

        $fase->delete();

        return redirect()->route('admin.calendario.index', $campeonato)->with('ok', 'Calendario borrado. Puedes generarlo de nuevo.');
    }
}
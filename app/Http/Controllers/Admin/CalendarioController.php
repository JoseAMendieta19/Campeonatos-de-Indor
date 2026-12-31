<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Fecha;
use App\Models\Partido;
use App\Services\GeneradorCalendario;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\Llave;
use App\Services\Llaves;

class CalendarioController extends Controller
{
    public function index(Request $request, Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->orderBy('nombre')->get();
        $fase = $campeonato->fases()->where('tipo', 'liga')->first();

        $fechas = collect();
        $descansan = collect();
        $faltan = [];

        if ($fase) {
            $fechas = $fase->fechas()->with('partidos.local', 'partidos.visitante')->orderBy('numero')->get();

            $descansan = $fechas->mapWithKeys(function ($fecha) use ($equipos) {
                $juegan = $fecha->partidos->pluck('local_id')->merge($fecha->partidos->pluck('visitante_id'));

                return [$fecha->id => $equipos->whereNotIn('id', $juegan)->pluck('nombre')->implode(', ')];
            });

            $existentes = $fechas->flatMap(fn ($f) => $f->partidos)
                ->map(fn ($p) => min($p->local_id, $p->visitante_id).'-'.max($p->local_id, $p->visitante_id))
                ->all();

            foreach ($equipos->values() as $i => $a) {
                foreach ($equipos->values()->slice($i + 1) as $b) {
                    if (! in_array(min($a->id, $b->id).'-'.max($a->id, $b->id), $existentes)) {
                        $faltan[] = $a->nombre.' vs '.$b->nombre;
                    }
                }
            }
        }

        // ---------- Etapas disponibles ----------
        $eliminatorias = $campeonato->fases()->where('tipo', 'eliminatoria')->orderBy('orden')->orderBy('id')->get();
        $hayPlayoff = $eliminatorias->contains('nombre', 'Play off');
        $hayFinal = $eliminatorias->contains(fn ($f) => $f->nombre !== 'Play off');

        $etapas = ['primera' => 'Primera fase'];

        if ($hayPlayoff) {
            $etapas['playoff'] = 'Play off';
        }

        if ($hayFinal) {
            $etapas['final'] = 'Fase final';
        }

        $porDefecto = $hayFinal ? 'final' : ($hayPlayoff ? 'playoff' : 'primera');
        $etapa = (string) $request->query('etapa', '');

        if (! isset($etapas[$etapa])) {
            $etapa = $porDefecto;
        }

        // ---------- Grupos de fechas de la etapa elegida ----------
        $grupos = collect();

        if ($etapa === 'primera') {
            if ($fase) {
                $grupos->push(['titulo' => null, 'fechas' => $fechas]);
            }
        } else {
            $fasesEtapa = $etapa === 'playoff'
                ? $eliminatorias->where('nombre', 'Play off')
                : $eliminatorias->where('nombre', '!=', 'Play off');

                        foreach ($fasesEtapa as $f) {
                $llaves = Llave::where('fase_id', $f->id)
                    ->with('fase', 'equipoA', 'equipoB', 'ganador', 'partidos.fecha', 'partidos.local', 'partidos.visitante')
                    ->orderBy('posicion')
                    ->get()
                    ->map(fn ($llave) => ['llave' => $llave, 'r' => Llaves::resumen($llave)]);

                $grupos->push([
                    'titulo' => $f->nombre,
                    'llaves' => $llaves,
                    'fechas' => $f->fechas()->with('partidos.local', 'partidos.visitante')->orderBy('numero')->get(),
                ]);
            }
        }

        // Estado de cada fecha y cuál se abre al entrar (la primera que no está completa).
        $estados = $grupos->flatMap(fn ($g) => $g['fechas'])
            ->mapWithKeys(fn ($f) => [$f->id => $this->estadoFecha($f)]);

        $abierta = $estados->filter(fn ($e) => ! $e['completa'])->keys()->first();

        return view('admin.calendario.index', compact(
            'campeonato', 'equipos', 'fase', 'descansan', 'faltan', 'etapas', 'etapa', 'grupos', 'estados', 'abierta'
        ));
    }

    /**
     * Resume cómo va una fecha: sin programar, programada, en juego o completada.
     */
    private function estadoFecha(Fecha $fecha): array
    {
        $partidos = $fecha->partidos;
        $total = $partidos->count();
        $jugados = $partidos->filter(fn ($p) => $p->yaSeJugo())->count();
        $programados = $partidos->filter(fn ($p) => $p->dia && $p->hora)->count();

        if ($total > 0 && $jugados === $total) {
            return ['clave' => 'completada', 'texto' => 'Completada', 'completa' => true];
        }

        if ($jugados > 0) {
            return ['clave' => 'en_juego', 'texto' => "En juego · {$jugados} de {$total} jugados", 'completa' => false];
        }

        if ($programados === 0) {
            return ['clave' => 'sin_programar', 'texto' => 'Sin programar', 'completa' => false];
        }

        if ($programados < $total) {
            return ['clave' => 'programada', 'texto' => "Programada a medias · {$programados} de {$total}", 'completa' => false];
        }

        $dias = $partidos->filter(fn ($p) => $p->dia)->sortBy(fn ($p) => $p->dia->timestamp)->values();
        $primero = $dias->first()->dia->locale('es')->isoFormat('ddd D/MM');
        $ultimo = $dias->last()->dia->locale('es')->isoFormat('ddd D/MM');

        return [
            'clave' => 'programada',
            'texto' => $primero === $ultimo ? "Programada · {$primero}" : "Programada · {$primero} al {$ultimo}",
            'completa' => false,
        ];
    }

    public function generar(Campeonato $campeonato)
    {
        if ($campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Reábrela en "Cerrar primera fase" si necesitas cambiar el calendario.');
        }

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
        if ($campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Reábrela en "Cerrar primera fase" si necesitas cambiar el calendario.');
        }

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
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Fase;
use App\Models\Fecha;
use App\Models\Llave;
use App\Models\Partido;
use App\Services\Estadisticas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\Llaves;

class SorteoController extends Controller
{
    public function show(Campeonato $campeonato)
    {
        $filas = Estadisticas::tabla($campeonato)->values()
            ->map(fn ($fila, $i) => $fila + ['pos' => $i + 1]);

        $directos = $filas->where('zona', 'directo')->values();
        $clasificados = $filas->where('zona', 'playoff')->values();

        $fase = $this->fasePlayoff($campeonato);

        $llaves = $fase
            ? Llave::where('fase_id', $fase->id)->with('equipoA', 'equipoB', 'ganador', 'partidos.fecha', 'partidos.local', 'partidos.visitante')->orderBy('posicion')->get()
            : collect();

        $fechas = $fase ? Fecha::where('fase_id', $fase->id)->orderBy('numero')->get() : collect();
        $resumenes = $llaves->mapWithKeys(fn ($llave) => [$llave->id => Llaves::resumen($llave)]);

        $habilitado = $campeonato->estado === 'primera_fase_cerrada' && ! $fase;
        $hayJugados = $llaves->flatMap->partidos->contains(fn ($p) => $p->yaSeJugo());

        return view('admin.sorteo.mostrar', compact(
            'campeonato', 'directos', 'clasificados', 'fase', 'llaves', 'fechas', 'habilitado', 'hayJugados','resumenes'
        ));
    }

    public function automatico(Campeonato $campeonato)
    {
        $clasificados = $this->clasificados($campeonato);

        if ($error = $this->puedeSortear($campeonato, $clasificados)) {
            return back()->with('error', $error);
        }

        $ids = $clasificados->pluck('equipo.id')->shuffle()->values();
        $pares = $ids->chunk(2)->map(function ($par) {
            $par = $par->values();

            return [$par[0], $par[1]];
        })->values()->all();

        $this->crear($campeonato, $pares);

        return redirect()->route('admin.sorteo.show', $campeonato)
            ->with('ok', 'Sorteo automático hecho: '.count($pares).' llaves con partidos de ida y vuelta.');
    }

    public function manual(Request $request, Campeonato $campeonato)
    {
        $clasificados = $this->clasificados($campeonato);

        if ($error = $this->puedeSortear($campeonato, $clasificados)) {
            return back()->with('error', $error);
        }

        $permitidos = $clasificados->pluck('equipo.id')->all();
        $llaves = intdiv(count($permitidos), 2);

        $request->validate([
            'pares' => ['required', 'array', 'size:'.$llaves],
            'pares.*.a' => ['required', 'integer', 'in:'.implode(',', $permitidos)],
            'pares.*.b' => ['required', 'integer', 'in:'.implode(',', $permitidos)],
        ], [
            'pares.required' => 'Completa todas las parejas.',
            'pares.size' => 'Deben ser exactamente '.$llaves.' parejas.',
            'pares.*.a.required' => 'Falta elegir un equipo en alguna pareja.',
            'pares.*.b.required' => 'Falta elegir un equipo en alguna pareja.',
            'pares.*.a.in' => 'Solo pueden participar los equipos de la zona de play off.',
            'pares.*.b.in' => 'Solo pueden participar los equipos de la zona de play off.',
        ]);

        $pares = collect($request->input('pares'))->map(fn ($p) => [(int) $p['a'], (int) $p['b']])->values();
        $usados = $pares->flatten();

        if ($usados->unique()->count() !== count($permitidos)) {
            return back()->withInput()->withErrors([
                'pares' => 'Cada equipo debe aparecer una sola vez, y ninguno puede enfrentarse a sí mismo.',
            ]);
        }

        $this->crear($campeonato, $pares->all());

        return redirect()->route('admin.sorteo.show', $campeonato)
            ->with('ok', 'Sorteo manual guardado: '.$pares->count().' llaves con partidos de ida y vuelta.');
    }

    public function destroy(Campeonato $campeonato)
    {
        $fase = $this->fasePlayoff($campeonato);

        if (! $fase || $campeonato->estado !== 'playoff') {
            return back()->with('error', 'No hay un sorteo de play off que se pueda rehacer.');
        }

        $llaveIds = Llave::where('fase_id', $fase->id)->pluck('id');
        $partidos = Partido::whereIn('llave_id', $llaveIds)->get();

        if ($partidos->contains(fn ($p) => $p->yaSeJugo())) {
            return back()->with('error', 'Ya hay partidos del play off con resultado: no se puede rehacer el sorteo.');
        }

        DB::transaction(function () use ($campeonato, $fase, $llaveIds) {
            Partido::whereIn('llave_id', $llaveIds)->delete();
            Llave::where('fase_id', $fase->id)->delete();
            Fecha::where('fase_id', $fase->id)->delete();
            $fase->delete();

            $campeonato->estado = 'primera_fase_cerrada';
            $campeonato->save();
        });

        return redirect()->route('admin.sorteo.show', $campeonato)->with('ok', 'Sorteo borrado. Puedes hacerlo de nuevo.');
    }

    private function fasePlayoff(Campeonato $campeonato): ?Fase
    {
        return $campeonato->fases()->where('tipo', 'eliminatoria')->where('nombre', 'Play off')->first();
    }

    private function clasificados(Campeonato $campeonato)
    {
        return Estadisticas::tabla($campeonato)->values()
            ->filter(fn ($fila) => $fila['zona'] === 'playoff')
            ->values();
    }

    private function puedeSortear(Campeonato $campeonato, $clasificados): ?string
    {
        if ($campeonato->estado !== 'primera_fase_cerrada') {
            return 'El sorteo solo se habilita con la primera fase cerrada y sin un sorteo ya hecho.';
        }

        if ($this->fasePlayoff($campeonato)) {
            return 'El sorteo del play off ya se hizo.';
        }

        if ($clasificados->isEmpty()) {
            return 'No hay equipos en zona de play off.';
        }

        if ($clasificados->count() % 2 !== 0) {
            return 'La cantidad de equipos de play off debe ser par. Revisa los cupos.';
        }

        return null;
    }

    /**
     * Crea la fase de play off, sus dos fechas (ida y vuelta), las llaves y los partidos.
     * Cada pareja es [local en la ida, local en la vuelta].
     */
    private function crear(Campeonato $campeonato, array $pares): void
    {
        DB::transaction(function () use ($campeonato, $pares) {
            $fase = Fase::forceCreate([
                'campeonato_id' => $campeonato->id,
                'nombre' => 'Play off',
                'tipo' => 'eliminatoria',
                'orden' => 2,
                'ida_vuelta' => true,
            ]);

            $ida = Fecha::forceCreate(['fase_id' => $fase->id, 'numero' => 1, 'etiqueta' => 'Play off · Ida']);
            $vuelta = Fecha::forceCreate(['fase_id' => $fase->id, 'numero' => 2, 'etiqueta' => 'Play off · Vuelta']);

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

                Partido::forceCreate([
                    'fecha_id' => $vuelta->id, 'llave_id' => $llave->id,
                    'local_id' => $b, 'visitante_id' => $a,
                    'estado' => 'programado', 'publicado' => false,
                ]);
            }

            $campeonato->estado = 'playoff';
            $campeonato->save();
        });
    }
}
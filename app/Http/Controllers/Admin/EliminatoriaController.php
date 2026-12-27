<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use App\Models\Fase;
use App\Models\Fecha;
use App\Models\Llave;
use App\Models\Partido;
use App\Services\ConstructorRondas;
use App\Services\Estadisticas;
use App\Services\Llaves;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EliminatoriaController extends Controller
{
    public function show(Campeonato $campeonato)
    {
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
                'fechas' => Fecha::where('fase_id', $fase->id)->orderBy('numero')->get(),
                'resumenes' => $llaves->mapWithKeys(fn ($llave) => [$llave->id => Llaves::resumen($llave)]),
            ];
        });

        $final = $bloques->first(fn ($b) => $b['fase']->nombre === 'Final');
        $tercero = $bloques->first(fn ($b) => $b['fase']->nombre === 'Tercer puesto');

        $campeon = $final ? $final['llaves']->first()?->ganador : null;
        $terceroGanador = $tercero ? $tercero['llaves']->first()?->ganador : null;

        $siguiente = $this->siguiente($campeonato);

        $ultimo = $bloques->reject(fn ($b) => $b['fase']->nombre === 'Tercer puesto')->last();
        $puedeRehacer = false;

        if ($ultimo && $ultimo['fase']->nombre !== 'Play off') {
            $mismaRonda = $bloques->filter(fn ($b) => $b['fase']->orden === $ultimo['fase']->orden);
            $hayJugados = $mismaRonda->contains(
                fn ($b) => $b['llaves']->flatMap(fn ($l) => $l->partidos)->contains(fn ($p) => $p->yaSeJugo())
            );
            $puedeRehacer = ! $hayJugados;
        }

        return view('admin.eliminatorias.mostrar', compact(
            'campeonato', 'bloques', 'campeon', 'terceroGanador', 'siguiente', 'puedeRehacer'
        ));
    }

    public function automatico(Request $request, Campeonato $campeonato)
    {
        $s = $this->siguiente($campeonato);

        if (! $s['participantes']) {
            return back()->with('error', $s['mensaje'] ?? 'No hay una ronda para armar.');
        }

        $evitar = $request->boolean('evitar_directos') && $s['mixto'];
        $pares = $this->parejasAutomaticas($s['participantes'], $evitar);

        $this->construir($campeonato, $s, $pares);

        return redirect()->route('admin.eliminatorias.show', $campeonato)
            ->with('ok', $s['nombre'].' armada por sorteo automático.');
    }

    public function manual(Request $request, Campeonato $campeonato)
    {
        $s = $this->siguiente($campeonato);

        if (! $s['participantes']) {
            return back()->with('error', $s['mensaje'] ?? 'No hay una ronda para armar.');
        }

        $ids = $s['participantes']->pluck('equipo.id')->all();
        $llaves = intdiv(count($ids), 2);

        $request->validate([
            'pares' => ['required', 'array', 'size:'.$llaves],
            'pares.*.a' => ['required', 'integer', 'in:'.implode(',', $ids)],
            'pares.*.b' => ['required', 'integer', 'in:'.implode(',', $ids)],
        ], [
            'pares.required' => 'Completa todas las parejas.',
            'pares.size' => 'Deben ser exactamente '.$llaves.' parejas.',
            'pares.*.a.required' => 'Falta elegir un equipo en alguna pareja.',
            'pares.*.b.required' => 'Falta elegir un equipo en alguna pareja.',
            'pares.*.a.in' => 'Solo pueden participar los equipos clasificados a esta ronda.',
            'pares.*.b.in' => 'Solo pueden participar los equipos clasificados a esta ronda.',
        ]);

        $pares = collect($request->input('pares'))->map(fn ($p) => [(int) $p['a'], (int) $p['b']])->values();

        if ($pares->flatten()->unique()->count() !== count($ids)) {
            return back()->withInput()->withErrors([
                'pares' => 'Cada equipo debe aparecer una sola vez, y ninguno puede enfrentarse a sí mismo.',
            ]);
        }

        if ($request->boolean('evitar_directos') && $s['mixto']) {
            $directos = $s['participantes']->where('origen', 'directo')->pluck('equipo.id')->all();
            $d = count($directos);
            $w = count($ids) - $d;
            $minimo = max(0, intdiv($d - $w, 2));

            $directoContraDirecto = $pares
                ->filter(fn ($p) => in_array($p[0], $directos, true) && in_array($p[1], $directos, true))
                ->count();

            if ($directoContraDirecto > $minimo) {
                return back()->withInput()->withErrors([
                    'pares' => 'Con la opción activada, los clasificados directos deben enfrentar a ganadores del play off siempre que sea posible. Hay '
                        .$directoContraDirecto.' pareja(s) de directos contra directos y lo mínimo posible es '.$minimo.'.',
                ]);
            }
        }

        $this->construir($campeonato, $s, $pares->all());

        return redirect()->route('admin.eliminatorias.show', $campeonato)
            ->with('ok', $s['nombre'].' armada manualmente.');
    }

    public function destroy(Campeonato $campeonato)
    {
        $rondas = Fase::where('campeonato_id', $campeonato->id)
            ->where('tipo', 'eliminatoria')
            ->where('nombre', '!=', 'Tercer puesto')
            ->orderBy('orden')
            ->get();

        $ultima = $rondas->last();

        if (! $ultima || $ultima->nombre === 'Play off') {
            return back()->with('error', 'No hay una ronda posterior al play off que se pueda rehacer. El play off se rehace desde su sorteo.');
        }

        $fases = Fase::where('campeonato_id', $campeonato->id)
            ->where('tipo', 'eliminatoria')
            ->where('orden', $ultima->orden)
            ->get();

        $llaveIds = Llave::whereIn('fase_id', $fases->pluck('id'))->pluck('id');
        $partidos = Partido::whereIn('llave_id', $llaveIds)->get();

        if ($partidos->contains(fn ($p) => $p->yaSeJugo())) {
            return back()->with('error', 'Ya hay partidos de esa ronda con resultado: no se puede rehacer.');
        }

        $anterior = $rondas->slice(0, -1)->last();

        DB::transaction(function () use ($campeonato, $fases, $llaveIds, $anterior) {
            Partido::whereIn('llave_id', $llaveIds)->delete();
            Llave::whereIn('fase_id', $fases->pluck('id'))->delete();
            Fecha::whereIn('fase_id', $fases->pluck('id'))->delete();
            Fase::whereIn('id', $fases->pluck('id'))->delete();

            $campeonato->estado = $anterior ? ConstructorRondas::slug($anterior->nombre) : 'primera_fase_cerrada';
            $campeonato->save();
        });

        return redirect()->route('admin.eliminatorias.show', $campeonato)->with('ok', 'Ronda borrada. Puedes armarla de nuevo.');
    }

    /**
     * Qué ronda se puede armar ahora y con quiénes.
     */
    private function siguiente(Campeonato $campeonato): array
    {
        $resultado = ['participantes' => null, 'nombre' => null, 'idaVuelta' => true, 'mensaje' => null, 'mixto' => false];

        if ($campeonato->estado === 'primera_fase') {
            $resultado['mensaje'] = 'Las rondas finales se arman después de cerrar la primera fase.';

            return $resultado;
        }

        $rondas = Fase::where('campeonato_id', $campeonato->id)
            ->where('tipo', 'eliminatoria')
            ->where('nombre', '!=', 'Tercer puesto')
            ->orderBy('orden')
            ->get();

        $ultima = $rondas->last();

        if (! $ultima) {
            if ($campeonato->estado !== 'primera_fase_cerrada') {
                return $resultado;
            }

            if (($campeonato->cupos_playoff ?? 0) > 0) {
                $resultado['mensaje'] = 'Hay equipos en play off: haz primero el sorteo del play off.';

                return $resultado;
            }

            $participantes = $this->directos($campeonato);
        } else {
            if ($ultima->nombre === 'Final') {
                return $resultado;
            }

            $llaves = Llave::where('fase_id', $ultima->id)->orderBy('posicion')->get();

            if ($llaves->whereNull('ganador_id')->isNotEmpty()) {
                $resultado['mensaje'] = 'Cuando todas las llaves de "'.$ultima->nombre.'" tengan ganador podrás armar la siguiente ronda.';

                return $resultado;
            }

            $ganadores = Equipo::whereIn('id', $llaves->pluck('ganador_id'))->get()->keyBy('id');

            $participantes = $llaves
                ->map(fn ($l) => ['equipo' => $ganadores[$l->ganador_id], 'origen' => 'ganador', 'pos' => null])
                ->values();

            if ($ultima->nombre === 'Play off') {
                $participantes = $this->directos($campeonato)->concat($participantes)->values();
            }
        }

        $n = $participantes->count();

        if ($n < 2 || $n % 2 !== 0) {
            $resultado['mensaje'] = "La siguiente ronda tendría {$n} equipos: debe ser un número par de al menos 2. Revisa los cupos.";

            return $resultado;
        }

        $resultado['participantes'] = $participantes;
        $resultado['nombre'] = ConstructorRondas::nombre($n);
        $resultado['idaVuelta'] = $n > 2;
        $resultado['mixto'] = $participantes->contains('origen', 'directo') && $participantes->contains('origen', 'ganador');

        return $resultado;
    }

    private function directos(Campeonato $campeonato)
    {
        return Estadisticas::tabla($campeonato)->values()
            ->map(fn ($fila, $i) => ['equipo' => $fila['equipo'], 'zona' => $fila['zona'], 'pos' => $i + 1])
            ->filter(fn ($fila) => $fila['zona'] === 'directo')
            ->map(fn ($fila) => ['equipo' => $fila['equipo'], 'origen' => 'directo', 'pos' => $fila['pos']])
            ->values();
    }

    private function parejasAutomaticas($participantes, bool $evitar): array
    {
        if ($evitar) {
            $directos = $participantes->where('origen', 'directo')->pluck('equipo.id')->shuffle()->values();
            $ganadores = $participantes->where('origen', 'ganador')->pluck('equipo.id')->shuffle()->values();
            $pares = [];

            while ($directos->isNotEmpty() && $ganadores->isNotEmpty()) {
                $par = [$directos->shift(), $ganadores->shift()];
                shuffle($par);
                $pares[] = $par;
            }

            // Los que sobran (si hay más directos que ganadores, o al revés) se emparejan entre sí.
            $resto = $directos->merge($ganadores)->shuffle()->values();

            foreach ($resto->chunk(2) as $par) {
                $par = $par->values();
                $pares[] = [$par[0], $par[1]];
            }

            shuffle($pares);

            return $pares;
        }

        return $participantes->pluck('equipo.id')->shuffle()->values()
            ->chunk(2)
            ->map(function ($par) {
                $par = $par->values();

                return [$par[0], $par[1]];
            })
            ->values()
            ->all();
    }

    private function construir(Campeonato $campeonato, array $s, array $pares): void
    {
        DB::transaction(function () use ($campeonato, $s, $pares) {
            $orden = ((int) $campeonato->fases()->max('orden')) + 1;

            ConstructorRondas::crear($campeonato, $s['nombre'], $orden, $s['idaVuelta'], $pares);

            if ($s['nombre'] === 'Final') {
                $this->crearTercerPuesto($campeonato, $orden);
            }

            $campeonato->estado = ConstructorRondas::slug($s['nombre']);
            $campeonato->save();
        });
    }

    /**
     * Si la ronda anterior era de semifinales (2 llaves), los dos perdedores juegan el tercer puesto.
     */
    private function crearTercerPuesto(Campeonato $campeonato, int $ordenFinal): void
    {
        $anterior = Fase::where('campeonato_id', $campeonato->id)
            ->where('tipo', 'eliminatoria')
            ->where('orden', '<', $ordenFinal)
            ->orderByDesc('orden')
            ->first();

        if (! $anterior) {
            return;
        }

        $llaves = Llave::where('fase_id', $anterior->id)->orderBy('posicion')->get();

        if ($llaves->count() !== 2 || $llaves->whereNull('ganador_id')->isNotEmpty()) {
            return;
        }

        $perdedores = $llaves->map(fn ($l) => $l->ganador_id === $l->equipo_a_id ? $l->equipo_b_id : $l->equipo_a_id)->values();

        ConstructorRondas::crear($campeonato, 'Tercer puesto', $ordenFinal, false, [[$perdedores[0], $perdedores[1]]]);
    }
}
<?php

namespace App\Http\Controllers\Publico;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use App\Models\Partido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use App\Services\Estadisticas;
use App\Models\Tarjeta;

class CampeonatoPublicoController extends Controller
{
    public function equipos(Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->withCount('jugadores')->orderBy('nombre')->get();

        return view('publico.inicio', compact('campeonato', 'equipos'));
    }

    public function equipo(Campeonato $campeonato, Equipo $equipo)
    {
        $jugadores = $equipo->jugadores()->withCount('goles')->orderBy('apellidos')->orderBy('nombres')->get();
        $porCategoria = $jugadores->countBy('categoria');

        // Tarjetas por jugador (solo los conteos, nunca los valores ni los pagos).
        $tarjetas = Tarjeta::whereIn('jugador_id', $jugadores->pluck('id'))
            ->selectRaw('jugador_id, tipo, COUNT(*) as total')
            ->groupBy('jugador_id', 'tipo')
            ->get();

        $amarillas = $tarjetas->where('tipo', 'amarilla')->pluck('total', 'jugador_id');
        $rojas = $tarjetas->where('tipo', 'roja')->pluck('total', 'jugador_id');

        $titulos = ['ARQ' => 'Porteros', 'DEF' => 'Defensas', 'MED' => 'Mediocampistas', 'DEL' => 'Delanteros'];

        $ordenar = fn ($lista) => $lista
            ->sort(fn ($a, $b) => [$a->numero_camiseta ?? 999, $a->apellidos] <=> [$b->numero_camiseta ?? 999, $b->apellidos])
            ->values();

        $grupos = collect($titulos)
            ->map(fn ($titulo, $clave) => ['titulo' => $titulo, 'jugadores' => $ordenar($jugadores->where('posicion', $clave))])
            ->values();

        $sinPosicion = $jugadores->filter(fn ($j) => ! $j->posicion || ! isset($titulos[$j->posicion]));
        $grupos->push(['titulo' => 'Sin posición', 'jugadores' => $ordenar($sinPosicion)]);

        $grupos = $grupos->filter(fn ($g) => $g['jugadores']->isNotEmpty())->values();

        return view('publico.equipo', compact('campeonato', 'equipo', 'jugadores', 'porCategoria', 'grupos', 'amarillas', 'rojas'));
    }

    public function partidos(Campeonato $campeonato, ?string $dia = null)
    {
        $partidos = Partido::whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonato->id))
            ->where('publicado', true)
            ->whereNotNull('dia')
            ->with('local', 'visitante', 'fecha.fase')
            ->orderBy('dia')
            ->orderBy('hora')
            ->get();

        if ($partidos->isEmpty()) {
            return view('publico.partidos', ['campeonato' => $campeonato, 'vacio' => true]);
        }

        $porDia = $partidos->groupBy(fn ($p) => $p->dia->format('Y-m-d'));
        $dias = $porDia->keys();

        // Por defecto: el primer día desde hoy en adelante; si ya pasaron todos, el último.
        $hoy = now()->format('Y-m-d');
        $actual = $dia ?? ($dias->first(fn ($d) => $d >= $hoy) ?? $dias->last());
        abort_unless($porDia->has($actual), 404);

        $chips = $dias->map(fn ($d) => [
            'valor' => $d,
            'etiqueta' => Str::ucfirst(Carbon::parse($d)->locale('es')->isoFormat('ddd D MMM')),
        ]);
        $titulo = Str::ucfirst(Carbon::parse($actual)->locale('es')->isoFormat('dddd D [de] MMMM'));
        $partidosDelDia = $porDia[$actual];
        $vacio = false;

        return view('publico.partidos', compact('campeonato', 'vacio', 'chips', 'actual', 'titulo', 'partidosDelDia'));
    }

    public function tabla(Campeonato $campeonato)
    {
        $filas = Estadisticas::tabla($campeonato);

        return view('publico.tabla', compact('campeonato', 'filas'));
    }

    public function goleadores(Campeonato $campeonato)
    {
        $goleadores = Estadisticas::goleadores($campeonato, 10);

        return view('publico.goleadores', compact('campeonato', 'goleadores'));
    }
}
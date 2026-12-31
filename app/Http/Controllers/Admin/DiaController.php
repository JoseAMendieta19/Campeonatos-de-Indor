<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Partido;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DiaController extends Controller
{
    private const SECCIONES = ['publicar', 'resultados', 'terminados'];

    public function index(Request $request, Campeonato $campeonato)
    {
        $partidos = $this->partidosDe($campeonato)
            ->whereNotNull('dia')
            ->with('local', 'visitante', 'fecha.fase')
            ->orderBy('dia')
            ->orderBy('hora')
            ->get();

        $dias = $partidos
            ->groupBy(fn ($p) => $p->dia->format('Y-m-d'))
            ->map(fn ($lista, $dia) => [
                'valor' => $dia,
                'titulo' => Str::ucfirst(Carbon::parse($dia)->locale('es')->isoFormat('dddd D [de] MMMM')),
                'partidos' => $lista,
                'sinPublicar' => $lista->where('publicado', false)->count(),
                'sinResultado' => $lista->reject(fn ($p) => $p->yaSeJugo())->count(),
            ])
            ->values();

        // Todas van de la fecha más cercana a la más lejana, menos "Terminados" (los más recientes primero).
        $secciones = [
            'publicar' => [
                'nombre' => 'Por publicar',
                'dias' => $dias->filter(fn ($d) => $d['sinPublicar'] > 0)->values(),
            ],
            'resultados' => [
                'nombre' => 'Faltan resultados',
                'dias' => $dias->filter(fn ($d) => $d['sinPublicar'] === 0 && $d['sinResultado'] > 0)->values(),
            ],
            'terminados' => [
                'nombre' => 'Terminados',
                'dias' => $dias->filter(fn ($d) => $d['sinPublicar'] === 0 && $d['sinResultado'] === 0)->reverse()->values(),
            ],
        ];

        $seccion = $this->seccionValida($request->query('seccion'));

        if (! $seccion) {
            $seccion = $secciones['resultados']['dias']->isNotEmpty()
                ? 'resultados'
                : ($secciones['publicar']['dias']->isNotEmpty() ? 'publicar' : 'terminados');
        }

        $sinProgramar = $this->partidosDe($campeonato)->whereNull('dia')->count();

        return view('admin.dias.index', compact('campeonato', 'secciones', 'seccion', 'sinProgramar'));
    }

    public function publicar(Request $request, Campeonato $campeonato, string $dia)
    {
        $hayPendientes = $this->partidosDe($campeonato)->where('dia', $dia)->where('publicado', false)->exists();

        $this->partidosDe($campeonato)->where('dia', $dia)->update(['publicado' => $hayPendientes]);

        $mensaje = $hayPendientes
            ? 'Día publicado. Los jugadores ya ven esos partidos.'
            : 'Día oculto. Los jugadores ya no ven esos partidos.';

        return redirect()
            ->route('admin.dias.index', [$campeonato, 'seccion' => $this->seccionValida($request->input('seccion'))])
            ->with('ok', $mensaje);
    }

    private function seccionValida(mixed $valor): ?string
    {
        return in_array($valor, self::SECCIONES, true) ? $valor : null;
    }

    private function partidosDe(Campeonato $campeonato)
    {
        return Partido::whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonato->id));
    }
}
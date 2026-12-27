<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Partido;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class DiaController extends Controller
{
    public function index(Campeonato $campeonato)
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
            ])
            ->values();

        $sinProgramar = $this->partidosDe($campeonato)->whereNull('dia')->count();

        return view('admin.dias.index', compact('campeonato', 'dias', 'sinProgramar'));
    }

    public function publicar(Campeonato $campeonato, string $dia)
    {
        $hayPendientes = $this->partidosDe($campeonato)->where('dia', $dia)->where('publicado', false)->exists();

        $this->partidosDe($campeonato)->where('dia', $dia)->update(['publicado' => $hayPendientes]);

        $mensaje = $hayPendientes
            ? 'Día publicado. Los jugadores ya ven esos partidos.'
            : 'Día oculto. Los jugadores ya no ven esos partidos.';

        return redirect()->route('admin.dias.index', $campeonato)->with('ok', $mensaje);
    }

    private function partidosDe(Campeonato $campeonato)
    {
        return Partido::whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonato->id));
    }
}
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use App\Models\Tarjeta;
use Illuminate\Http\Request;

class TarjetaController extends Controller
{
        public function index(Request $request, Campeonato $campeonato)
    {
        $seccion = $request->query('seccion') === 'inscripciones' ? 'inscripciones' : 'tarjetas';
        $estado = $request->query('estado') === 'canceladas' ? 'canceladas' : 'pendientes';

        // ---- Tarjetas: una fila por equipo que tenga tarjetas ----
        $tarjetas = Tarjeta::whereHas('jugador.equipo', fn ($q) => $q->where('campeonato_id', $campeonato->id))
            ->with('jugador.equipo')
            ->get();

        $filasTarjetas = $tarjetas
            ->groupBy(fn ($t) => $t->jugador->equipo_id)
            ->map(function ($lista) {
                $pendientes = $lista->where('pagada', false);

                return [
                    'equipo' => $lista->first()->jugador->equipo,
                    'pendientes' => $pendientes->count(),
                    'amarillas' => $pendientes->where('tipo', 'amarilla')->count(),
                    'rojas' => $pendientes->where('tipo', 'roja')->count(),
                    'monto' => (float) $pendientes->sum('valor'),
                    'pagado' => (float) $lista->where('pagada', true)->sum('valor'),
                ];
            })
            ->sortBy(fn ($fila) => $fila['equipo']->nombre)
            ->values();

        // ---- Inscripciones: una fila por equipo ----
        $filasInscripciones = $campeonato->equipos()->orderBy('nombre')->get()
            ->map(fn ($equipo) => [
                'equipo' => $equipo,
                'costo' => (float) $equipo->valor_inscripcion,
                'pagado' => (float) $equipo->valor_pagado,
                'debe' => (float) $equipo->debe,
            ]);

        $deboTarjetas = fn ($fila) => $fila['pendientes'] > 0;
        $deboInscripcion = fn ($fila) => $fila['debe'] > 0;

        $contadores = [
            'tarjetas' => $filasTarjetas->filter($deboTarjetas)->count(),
            'inscripciones' => $filasInscripciones->filter($deboInscripcion)->count(),
        ];

        if ($seccion === 'tarjetas') {
            $filas = $filasTarjetas;
            $esPendiente = $deboTarjetas;
            $porCobrar = $filasTarjetas->sum('monto');
            $cobrado = $filasTarjetas->sum('pagado');
        } else {
            $filas = $filasInscripciones;
            $esPendiente = $deboInscripcion;
            $porCobrar = $filasInscripciones->sum('debe');
            $cobrado = $filasInscripciones->sum('pagado');
        }

        $cuenta = [
            'pendientes' => $filas->filter($esPendiente)->count(),
            'canceladas' => $filas->reject($esPendiente)->count(),
        ];

        $filas = ($estado === 'pendientes' ? $filas->filter($esPendiente) : $filas->reject($esPendiente))->values();

        return view('admin.tarjetas.index', compact(
            'campeonato', 'seccion', 'estado', 'filas', 'porCobrar', 'cobrado', 'cuenta', 'contadores'
        ));
    }

        public function equipo(Request $request, Equipo $equipo)
    {
        $campeonato = $equipo->campeonato;
        $estado = $request->query('estado') === 'pagadas' ? 'pagadas' : 'pendientes';

        $tarjetas = Tarjeta::whereHas('jugador', fn ($q) => $q->where('equipo_id', $equipo->id))
            ->with('jugador', 'partido.local', 'partido.visitante', 'partido.fecha.fase')
            ->get();

        $todos = $tarjetas
            ->groupBy('jugador_id')
            ->map(fn ($lista) => [
                'jugador' => $lista->first()->jugador,
                'tarjetas' => $lista->sortBy(fn ($t) => ($t->pagada ? '1' : '0').str_pad($t->id, 10, '0', STR_PAD_LEFT)),
                'pendiente' => (float) $lista->where('pagada', false)->sum('valor'),
            ])
            ->sortBy(fn ($grupo) => $grupo['jugador']->apellidos)
            ->values();

        $totalPendiente = $todos->sum('pendiente');

        $cuenta = [
            'pendientes' => $todos->filter(fn ($g) => $g['pendiente'] > 0)->count(),
            'pagadas' => $todos->filter(fn ($g) => $g['pendiente'] <= 0)->count(),
        ];

        $porJugador = $todos
            ->filter(fn ($g) => $estado === 'pendientes' ? $g['pendiente'] > 0 : $g['pendiente'] <= 0)
            ->values();

        return view('admin.tarjetas.equipo', compact('campeonato', 'equipo', 'porJugador', 'totalPendiente', 'estado', 'cuenta'));
    }

    public function alternarPago(Request $request, Tarjeta $tarjeta)
    {
        $tarjeta->update(['pagada' => ! $tarjeta->pagada]);

        return redirect()->route('admin.tarjetas.equipo', [
            'equipo' => $tarjeta->jugador->equipo,
            'estado' => $request->input('estado') === 'pagadas' ? 'pagadas' : 'pendientes',
        ])->with('ok', $tarjeta->pagada ? 'Tarjeta marcada como pagada.' : 'Pago deshecho: la tarjeta vuelve a estar pendiente.');
    }

    public function pagarTodas(Equipo $equipo)
    {
        Tarjeta::whereHas('jugador', fn ($q) => $q->where('equipo_id', $equipo->id))
            ->where('pagada', false)
            ->update(['pagada' => true]);

        return redirect()->route('admin.tarjetas.index', $equipo->campeonato)
            ->with('ok', $equipo->nombre.' quedó al día con sus tarjetas.');
    }
}
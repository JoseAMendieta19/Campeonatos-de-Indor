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
        $verPagadas = $request->boolean('ver_pagadas');

        $tarjetas = Tarjeta::whereHas('jugador.equipo', fn ($q) => $q->where('campeonato_id', $campeonato->id))
            ->with('jugador.equipo')
            ->get();

        $resumen = $tarjetas
            ->groupBy(fn ($t) => $t->jugador->equipo_id)
            ->map(function ($lista) {
                $pendientes = $lista->where('pagada', false);

                return [
                    'equipo' => $lista->first()->jugador->equipo,
                    'pendientes' => $pendientes->count(),
                    'amarillas' => $pendientes->where('tipo', 'amarilla')->count(),
                    'rojas' => $pendientes->where('tipo', 'roja')->count(),
                    'monto' => $pendientes->sum('valor'),
                ];
            })
            ->sortBy(fn ($fila) => $fila['equipo']->nombre)
            ->values();

        $porCobrar = $resumen->sum('monto');

        if (! $verPagadas) {
            $resumen = $resumen->filter(fn ($fila) => $fila['pendientes'] > 0)->values();
        }

        return view('admin.tarjetas.index', compact('campeonato', 'resumen', 'porCobrar', 'verPagadas'));
    }

    public function equipo(Equipo $equipo)
    {
        $campeonato = $equipo->campeonato;

        $tarjetas = Tarjeta::whereHas('jugador', fn ($q) => $q->where('equipo_id', $equipo->id))
            ->with('jugador', 'partido.local', 'partido.visitante', 'partido.fecha.fase')
            ->get();

        $porJugador = $tarjetas
            ->groupBy('jugador_id')
            ->map(fn ($lista) => [
                'jugador' => $lista->first()->jugador,
                'tarjetas' => $lista->sortBy(fn ($t) => ($t->pagada ? '1' : '0').str_pad($t->id, 10, '0', STR_PAD_LEFT)),
                'pendiente' => $lista->where('pagada', false)->sum('valor'),
            ])
            ->sortBy(fn ($grupo) => $grupo['jugador']->apellidos)
            ->values();

        $totalPendiente = $porJugador->sum('pendiente');

        return view('admin.tarjetas.equipo', compact('campeonato', 'equipo', 'porJugador', 'totalPendiente'));
    }

    public function alternarPago(Tarjeta $tarjeta)
    {
        $tarjeta->update(['pagada' => ! $tarjeta->pagada]);

        return redirect()->route('admin.tarjetas.equipo', $tarjeta->jugador->equipo)
            ->with('ok', $tarjeta->pagada ? 'Tarjeta marcada como pagada.' : 'Pago deshecho: la tarjeta vuelve a estar pendiente.');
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
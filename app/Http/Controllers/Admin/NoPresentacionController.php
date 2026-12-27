<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Partido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class NoPresentacionController extends Controller
{
    public function store(Request $request, Partido $partido)
    {
        $fase = $partido->fecha->fase;
        if ($fase->tipo === 'liga' && $fase->campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Para cambiar resultados, reábrela en "Cerrar primera fase".');
        }

        if ($partido->llave_id) {
            return back()->with('error', 'La no presentación en llaves de eliminación todavía no está definida: consúltalo con el organizador.');
        }

        $request->validate([
            'equipo_ausente_id' => ['required', 'in:'.$partido->local_id.','.$partido->visitante_id],
        ], [
            'equipo_ausente_id.required' => 'Elige qué equipo no se presentó.',
            'equipo_ausente_id.in' => 'Ese equipo no juega este partido.',
        ]);

        if ($partido->yaSeJugo()) {
            return back()->with('error', 'Este partido ya tiene resultado. Bórralo primero si quieres marcar una no presentación.');
        }

        $ausente = Equipo::findOrFail($request->input('equipo_ausente_id'));
        $eliminado = false;

        DB::transaction(function () use ($partido, $ausente, &$eliminado) {
            $this->dejarComoNoPresentacion($partido, $ausente);

            $ausente->increment('no_presentaciones');
            $ausente->refresh();

            if ($ausente->no_presentaciones >= 2 && ! $ausente->eliminado) {
                $this->eliminar($ausente);
                $eliminado = true;
            }
        });

        $mensaje = $ausente->nombre.' no se presentó: partido 3-0 para el rival.';
        if ($eliminado) {
            $mensaje .= ' Era su segunda ausencia: el equipo quedó ELIMINADO y todos sus partidos pasaron a 3-0 en contra.';
        }

        return $this->volver($partido)->with('ok', $mensaje);
    }

    public function destroy(Partido $partido)
    {
        $fase = $partido->fecha->fase;
        if ($fase->tipo === 'liga' && $fase->campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Para cambiar resultados, reábrela en "Cerrar primera fase".');
        }
        if ($partido->estado !== 'no_presentacion' || ! $partido->equipo_ausente_id) {
            return back()->with('error', 'Este partido no tiene una no presentación.');
        }

        $ausente = Equipo::findOrFail($partido->equipo_ausente_id);

        if ($ausente->eliminado) {
            return back()->with('error', $ausente->nombre.' ya está eliminado. La eliminación no se puede deshacer desde el sistema.');
        }

        DB::transaction(function () use ($partido, $ausente) {
            $partido->update([
                'goles_local' => null,
                'goles_visitante' => null,
                'estado' => 'programado',
                'equipo_ausente_id' => null,
            ]);

            if ($ausente->no_presentaciones > 0) {
                $ausente->decrement('no_presentaciones');
            }
        });

        return $this->volver($partido)->with('ok', 'No presentación deshecha: el partido vuelve a estar pendiente.');
    }

    private function dejarComoNoPresentacion(Partido $partido, Equipo $ausente): void
    {
        $ausenteEsLocal = $partido->local_id === $ausente->id;

        $partido->update([
            'goles_local' => $ausenteEsLocal ? 0 : 3,
            'goles_visitante' => $ausenteEsLocal ? 3 : 0,
            'estado' => 'no_presentacion',
            'equipo_ausente_id' => $ausente->id,
        ]);
    }

    /**
     * Elimina al equipo y pasa a 3-0 en contra todos sus partidos de la fase de liga.
     * Los goles de los jugadores se conservan para la tabla de goleadores.
     */
    private function eliminar(Equipo $equipo): void
    {
        $equipo->update(['eliminado' => true]);

        $partidos = Partido::where(fn ($q) => $q->where('local_id', $equipo->id)->orWhere('visitante_id', $equipo->id))
            ->whereHas('fecha.fase', fn ($q) => $q->where('tipo', 'liga'))
            ->get();

        foreach ($partidos as $partido) {
            // Si el rival ya había faltado en ese partido, se deja como está.
            if ($partido->estado === 'no_presentacion') {
                continue;
            }

            $this->dejarComoNoPresentacion($partido, $equipo);
        }
    }

    private function volver(Partido $partido)
    {
        $fecha = $partido->fecha;

        return $partido->dia
            ? redirect()->route('admin.dias.index', $fecha->fase->campeonato)
            : redirect()->route('admin.fechas.show', $fecha);
    }
}
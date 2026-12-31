<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Partido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
        $presente = $partido->local_id === $ausente->id ? $partido->visitante : $partido->local;
        $jugadorId = $this->goleadorValido($request, $presente);
        $eliminado = false;

        DB::transaction(function () use ($partido, $ausente, $jugadorId, &$eliminado) {
            $this->dejarComoNoPresentacion($partido, $ausente);
            $this->asignarGoles($partido, $jugadorId);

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

        return $this->volver($partido, $request)->with('ok', $mensaje);
    }

    /**
     * Cambia (o asigna por primera vez) el jugador que se lleva los 3 goles.
     */
    public function update(Request $request, Partido $partido)
    {
        $fase = $partido->fecha->fase;
        if ($fase->tipo === 'liga' && $fase->campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Para cambiar resultados, reábrela en "Cerrar primera fase".');
        }

        if ($partido->estado !== 'no_presentacion' || ! $partido->equipo_ausente_id) {
            return back()->with('error', 'Este partido no tiene una no presentación.');
        }

        // Si el partido conserva goles reales de varios jugadores, no se pisan.
        $goles = $partido->goles()->get();
        $sePuedeReasignar = $goles->isEmpty() || ($goles->count() === 3 && $goles->pluck('jugador_id')->unique()->count() === 1);

        if (! $sePuedeReasignar) {
            return back()->with('error', 'Este partido conserva los goles reales de sus jugadores: no se pueden reasignar.');
        }

        $presente = $partido->equipo_ausente_id === $partido->local_id ? $partido->visitante : $partido->local;
        $jugadorId = $this->goleadorValido($request, $presente);

        if ($jugadorId === null) {
            return back()->with('error', $presente->nombre.' no tiene jugadores inscritos: no hay a quién asignar los goles.');
        }

        DB::transaction(fn () => $this->asignarGoles($partido, $jugadorId));

        return $this->volver($partido, $request)->with('ok', 'Goleador guardado: los 3 goles quedaron asignados.');
    }

    public function destroy(Request $request, Partido $partido)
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
            $partido->goles()->delete();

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

        return $this->volver($partido, $request)->with('ok', 'No presentación deshecha: el partido vuelve a estar pendiente.');
    }

    /**
     * Si el equipo que sí vino tiene jugadores, hay que elegir uno de ellos. Si no tiene, no se asigna goleador.
     */
    private function goleadorValido(Request $request, Equipo $presente): ?int
    {
        if (! $presente->jugadores()->exists()) {
            return null;
        }

        $datos = $request->validate([
            'jugador_id' => ['required', 'integer', Rule::exists('jugadores', 'id')->where('equipo_id', $presente->id)],
        ], [
            'jugador_id.required' => 'Elige el jugador de '.$presente->nombre.' que se lleva los 3 goles.',
            'jugador_id.exists' => 'Ese jugador no es de '.$presente->nombre.'.',
        ]);

        return (int) $datos['jugador_id'];
    }

    /**
     * Deja los 3 goles del partido a nombre de un solo jugador (cuentan en la tabla de goleadores).
     */
    private function asignarGoles(Partido $partido, ?int $jugadorId): void
    {
        $partido->goles()->delete();

        if (! $jugadorId) {
            return;
        }

        for ($i = 0; $i < 3; $i++) {
            $partido->goles()->create(['jugador_id' => $jugadorId]);
        }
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

    private function volver(Partido $partido, Request $request)
    {
        $fecha = $partido->fecha;
        $origen = $request->input('volver');

        if ($origen === 'fecha') {
            return redirect()->route('admin.fechas.show', $fecha);
        }

        if ($origen === 'dias') {
            return redirect()->route('admin.dias.index', [$fecha->fase->campeonato, 'seccion' => $request->input('seccion')]);
        }

        // Sin origen conocido: como antes.
        return $partido->dia
            ? redirect()->route('admin.dias.index', $fecha->fase->campeonato)
            : redirect()->route('admin.fechas.show', $fecha);
    }
}
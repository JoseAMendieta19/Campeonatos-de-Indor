<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Partido;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\Llave;
use App\Services\Llaves;

class ResultadoController extends Controller
{
    public function edit(Request $request, Partido $partido)
    {
        $partido->load('local.jugadores', 'visitante.jugadores', 'fecha.fase');

        $golesPorJugador = $partido->goles()->get()->countBy('jugador_id');

        $tarjetas = $partido->tarjetas()->get();
        $amarillas = $tarjetas->where('tipo', 'amarilla')->countBy('jugador_id');
        $rojas = $tarjetas->where('tipo', 'roja')->keyBy('jugador_id');

        $jugadoresLocal = $partido->local->jugadores->sortBy('apellidos')->values();
        $jugadoresVisitante = $partido->visitante->jugadores->sortBy('apellidos')->values();

        // Si ya hay marcador, los autogoles son lo que sobra después de contar los goles de los jugadores.
        $autogoles = function ($jugadores, $marcador) use ($golesPorJugador) {
            if ($marcador === null) {
                return 0;
            }

            return max(0, $marcador - $jugadores->sum(fn ($j) => $golesPorJugador[$j->id] ?? 0));
        };

        $bloques = [
            [
                'equipo' => $partido->local,
                'jugadores' => $jugadoresLocal,
                'campo' => 'autogoles_local',
                'autogoles' => $autogoles($jugadoresLocal, $partido->goles_local),
            ],
            [
                'equipo' => $partido->visitante,
                'jugadores' => $jugadoresVisitante,
                'campo' => 'autogoles_visitante',
                'autogoles' => $autogoles($jugadoresVisitante, $partido->goles_visitante),
            ],
        ];

        $origen = in_array($request->query('volver'), ['fecha', 'dias'], true) ? $request->query('volver') : null;

        // Si es un partido de eliminación, se muestra el estado de su llave.
        $llave = null;
        $resumen = null;

        if ($partido->llave_id) {
            $llave = Llave::with('fase', 'equipoA', 'equipoB', 'ganador', 'partidos.fecha', 'partidos.local', 'partidos.visitante')
                ->find($partido->llave_id);
            $resumen = Llaves::resumen($llave);
        }

        return view('admin.resultados.editar', compact('partido', 'bloques', 'golesPorJugador', 'amarillas', 'rojas', 'origen', 'llave', 'resumen'));
    }

    public function update(Request $request, Partido $partido)
    {
        $fase = $partido->fecha->fase;
        if ($fase->tipo === 'liga' && $fase->campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Para cambiar resultados, reábrela en "Cerrar primera fase".');
        }
        if ($partido->llave_id && Llaves::siguienteRondaArmada($partido->fecha->fase)) {
            return back()->with('error', 'La siguiente ronda ya está armada. Para cambiar este resultado, rehaz primero esa ronda en Eliminatorias.');
        }
        if ($partido->estado === 'no_presentacion') {
            return back()->with('error', 'Este partido es una no presentación (3-0). Para cambiarlo usa "Deshacer no presentación".');
        }
        
        $request->validate([
            'goles.*' => ['nullable', 'integer', 'min:0', 'max:20'],
            'autogoles_local' => ['nullable', 'integer', 'min:0', 'max:10'],
            'autogoles_visitante' => ['nullable', 'integer', 'min:0', 'max:10'],
            'amarillas.*' => ['nullable', 'integer', 'min:0', 'max:3'],
            'roja.*' => ['nullable', 'in:1,2'],
        ], [
            'goles.*.integer' => 'Los goles deben ser números enteros.',
            'goles.*.min' => 'Los goles no pueden ser negativos.',
            'goles.*.max' => 'Un jugador no puede tener más de 20 goles.',
            'autogoles_local.integer' => 'Los autogoles deben ser números enteros.',
            'autogoles_local.min' => 'Los autogoles no pueden ser negativos.',
            'autogoles_visitante.integer' => 'Los autogoles deben ser números enteros.',
            'autogoles_visitante.min' => 'Los autogoles no pueden ser negativos.',
            'amarillas.*.integer' => 'Las amarillas deben ser números enteros.',
            'amarillas.*.min' => 'Las amarillas no pueden ser negativas.',
            'amarillas.*.max' => 'Un jugador no puede tener más de 3 amarillas en un partido.',
            'roja.*.in' => 'La suspensión de la roja debe ser de 1 o 2 partidos.',
        ]);

        $idsLocal = $partido->local->jugadores()->pluck('id')->all();
        $idsVisitante = $partido->visitante->jugadores()->pluck('id')->all();
        $permitidos = array_merge($idsLocal, $idsVisitante);

        // Solo se aceptan datos de jugadores de estos dos equipos.
        $goles = collect($request->input('goles', []))
            ->only($permitidos)
            ->map(fn ($n) => (int) $n)
            ->filter(fn ($n) => $n > 0);

        $amarillas = collect($request->input('amarillas', []))
            ->only($permitidos)
            ->map(fn ($n) => (int) $n)
            ->filter(fn ($n) => $n > 0);

        $rojas = collect($request->input('roja', []))
            ->only($permitidos)
            ->filter(fn ($v) => in_array($v, ['1', '2'], true))
            ->map(fn ($v) => (int) $v);

        $golesLocal = $goles->only($idsLocal)->sum() + (int) $request->input('autogoles_local', 0);
        $golesVisitante = $goles->only($idsVisitante)->sum() + (int) $request->input('autogoles_visitante', 0);

        $campeonato = $partido->fecha->fase->campeonato;

        DB::transaction(function () use ($partido, $goles, $amarillas, $rojas, $golesLocal, $golesVisitante, $campeonato) {
            $partido->goles()->delete();

            foreach ($goles as $jugadorId => $cantidad) {
                for ($i = 0; $i < $cantidad; $i++) {
                    $partido->goles()->create(['jugador_id' => $jugadorId]);
                }
            }

            $this->sincronizarTarjetas($partido, $amarillas, $rojas, $campeonato);

            $partido->update([
                'goles_local' => $golesLocal,
                'goles_visitante' => $golesVisitante,
                'estado' => 'jugado',
            ]);
        });

                $mensaje = "Resultado guardado: {$golesLocal} - {$golesVisitante}.";

        if ($partido->llave_id && $llave = Llave::find($partido->llave_id)) {
            $mensaje .= Llaves::actualizar($llave);
            $llave->refresh();

            // Llave empatada sin penales: te quedas aquí para anotarlos de una vez.
            if ($llave->ganador_id === null && Llaves::resumen($llave)['empatado']) {
                return redirect()
                    ->route('admin.resultados.edit', [$partido, 'volver' => $request->input('volver'), 'seccion' => $request->input('seccion')])
                    ->with('ok', $mensaje);
            }
        }

        return $this->volver($partido, $request->input('volver'))->with('ok', $mensaje);
    }

    public function destroy(Request $request, Partido $partido)
    {
        $fase = $partido->fecha->fase;
        if ($fase->tipo === 'liga' && $fase->campeonato->estado !== 'primera_fase') {
            return back()->with('error', 'La primera fase está cerrada. Para cambiar resultados, reábrela en "Cerrar primera fase".');
        }
        if ($partido->llave_id && Llaves::siguienteRondaArmada($partido->fecha->fase)) {
            return back()->with('error', 'La siguiente ronda ya está armada. Para cambiar este resultado, rehaz primero esa ronda en Eliminatorias.');
        }

        if ($partido->estado === 'no_presentacion') {
            return back()->with('error', 'Este partido es una no presentación (3-0). Para cambiarlo usa "Deshacer no presentación".');
        }

        if ($partido->tarjetas()->where('pagada', true)->exists()) {
            return back()->with('error', 'No se puede borrar el resultado: hay tarjetas de este partido que ya están pagadas. Desmárcalas primero en Tarjetas y cobros.');
        }

        DB::transaction(function () use ($partido) {
            $partido->goles()->delete();
            $partido->tarjetas()->delete();
            $partido->update(['goles_local' => null, 'goles_visitante' => null, 'estado' => 'programado']);
        });

        if ($partido->llave_id && $llave = Llave::find($partido->llave_id)) {
            Llaves::actualizar($llave);
        }

        return $this->volver($partido, $request->input('volver'))->with('ok', 'Resultado borrado.');
    }

    /**
     * Deja las tarjetas del partido como pidió el administrador, sin perder las que ya están pagadas.
     */
    private function sincronizarTarjetas(Partido $partido, Collection $amarillas, Collection $rojas, Campeonato $campeonato): void
    {
        $existentes = $partido->tarjetas()->get();

        $jugadores = $existentes->pluck('jugador_id')
            ->merge($amarillas->keys())
            ->merge($rojas->keys())
            ->unique();

        foreach ($jugadores as $jugadorId) {
            $this->sincronizarTipo(
                $partido, $existentes->where('jugador_id', $jugadorId)->where('tipo', 'amarilla'),
                $jugadorId, 'amarilla', (int) ($amarillas[$jugadorId] ?? 0), $campeonato->precio_amarilla, null
            );

            $this->sincronizarTipo(
                $partido, $existentes->where('jugador_id', $jugadorId)->where('tipo', 'roja'),
                $jugadorId, 'roja', isset($rojas[$jugadorId]) ? 1 : 0, $campeonato->precio_roja, $rojas[$jugadorId] ?? null
            );
        }
    }

    private function sincronizarTipo(Partido $partido, Collection $existentes, int $jugadorId, string $tipo, int $deseadas, $valor, ?int $suspension): void
    {
        // Las pagadas van primero, así son las últimas en borrarse.
        $ordenadas = $existentes->sortByDesc('pagada')->values();

        foreach ($ordenadas->slice($deseadas) as $sobrante) {
            $sobrante->delete();
        }

        foreach ($ordenadas->take($deseadas) as $tarjeta) {
            if ($tipo === 'roja' && $tarjeta->partidos_suspension !== $suspension) {
                $tarjeta->update(['partidos_suspension' => $suspension]);
            }
        }

        for ($i = $ordenadas->count(); $i < $deseadas; $i++) {
            $partido->tarjetas()->create([
                'jugador_id' => $jugadorId,
                'tipo' => $tipo,
                'valor' => $valor,
                'pagada' => false,
                'partidos_suspension' => $suspension,
            ]);
        }
    }

    private function volver(Partido $partido, ?string $origen = null)
    {
        $fecha = $partido->fecha;

        if ($origen === 'fecha') {
            return redirect()->route('admin.fechas.show', $fecha);
        }

        if ($origen === 'dias') {
            return redirect()->route('admin.dias.index', [$fecha->fase->campeonato, 'seccion' => request()->input('seccion')]);
        }

        // Sin origen conocido: como antes.
        return $partido->dia
            ? redirect()->route('admin.dias.index', $fecha->fase->campeonato)
            : redirect()->route('admin.fechas.show', $fecha);
    }
}
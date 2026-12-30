<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use App\Models\Fase;
use App\Models\Fecha;
use App\Models\Gol;
use App\Models\Jugador;
use App\Models\Llave;
use App\Models\Partido;
use App\Models\Tarjeta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use App\Models\Equipo;
use Illuminate\Validation\ValidationException;

class CampeonatoController extends Controller
{
    public function index()
    {
        $campeonatos = Campeonato::latest()->get();

        return view('admin.campeonatos.index', compact('campeonatos'));
    }

    public function show(Campeonato $campeonato)
    {
        $campeonato->loadCount('equipos');

        return view('admin.campeonatos.panel', compact('campeonato'));
    }

    public function create()
    {
        $campeonato = new Campeonato([
            'precio_amarilla' => 0.50,
            'precio_roja' => 1.00,
        ]);

        return view('admin.campeonatos.crear', compact('campeonato'));
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);
        $datos['slug'] = $this->slugUnico($datos['nombre']);

        Campeonato::create($datos);

        return redirect()->route('admin.campeonatos.index')->with('ok', 'Campeonato creado.');
    }

    public function edit(Campeonato $campeonato)
    {
        $resumen = [
            'equipos' => $campeonato->equipos()->count(),
            'jugadores' => Jugador::whereHas('equipo', fn ($q) => $q->where('campeonato_id', $campeonato->id))->count(),
            'partidos' => Partido::whereHas('fecha.fase', fn ($q) => $q->where('campeonato_id', $campeonato->id))->count(),
        ];

        return view('admin.campeonatos.configuracion', compact('campeonato', 'resumen'));
    }

    public function update(Request $request, Campeonato $campeonato)
    {
        $campeonato->update($this->validar($request, $campeonato));
        // La inscripción es igual para todos: si cambió, cambia en todos los equipos (la marca de "pagó" no se toca).
        $campeonato->equipos()->update(['valor_inscripcion' => $campeonato->valor_inscripcion]);
        Equipo::sincronizarPagadas($campeonato);

        // El patrón de edición controlada pide JSON: así la pantalla se queda donde está y se actualiza sola.
        if ($request->expectsJson()) {
            return response()->json([
                'mensaje' => 'Cambios guardados.',
                'nombre' => $campeonato->nombre,
                'valores' => [
                    'nombre' => $campeonato->nombre,
                    'precio_amarilla' => number_format((float) $campeonato->precio_amarilla, 2, '.', ''),
                    'precio_roja' => number_format((float) $campeonato->precio_roja, 2, '.', ''),
                    'valor_inscripcion' => number_format((float) $campeonato->valor_inscripcion, 2, '.', ''),
                ],
            ]);
        }

        return redirect()->route('admin.campeonatos.show', $campeonato)->with('ok', 'Cambios guardados.');
    }

     public function destroy(Request $request, Campeonato $campeonato)
    {
        // Este campo solo lo llena la pantalla cuando se aceptaron los dos avisos.
        if ($request->input('confirmacion') !== 'si') {
            return back()->with('error', 'Para eliminar el campeonato debes aceptar los dos avisos.');
        }

        $nombre = $campeonato->nombre;
        $fotos = [];

        DB::transaction(function () use ($campeonato, &$fotos) {
            $faseIds = Fase::where('campeonato_id', $campeonato->id)->pluck('id');
            $fechaIds = Fecha::whereIn('fase_id', $faseIds)->pluck('id');
            $partidoIds = Partido::whereIn('fecha_id', $fechaIds)->pluck('id');

            Gol::whereIn('partido_id', $partidoIds)->delete();
            Tarjeta::whereIn('partido_id', $partidoIds)->delete();
            Partido::whereIn('id', $partidoIds)->delete();
            Llave::whereIn('fase_id', $faseIds)->delete();
            Fecha::whereIn('id', $fechaIds)->delete();
            Fase::whereIn('id', $faseIds)->delete();

            $equipoIds = $campeonato->equipos()->pluck('id');
            $fotos = Jugador::whereIn('equipo_id', $equipoIds)->whereNotNull('foto')->pluck('foto')->all();

            Jugador::whereIn('equipo_id', $equipoIds)->delete();
            $campeonato->equipos()->delete();
            $campeonato->delete();
        });

        // Las fotos se borran del disco solo si la base de datos se borró bien.
        if ($fotos) {
            Storage::disk('public')->delete($fotos);
        }

        return redirect()->route('admin.campeonatos.index')->with('ok', "Campeonato «{$nombre}» eliminado.");
    }

        private function validar(Request $request, ?Campeonato $campeonato = null): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('campeonatos', 'nombre')->ignore($campeonato)],
            'precio_amarilla' => ['required', 'numeric', 'min:0', 'max:100'],
            'precio_roja' => ['required', 'numeric', 'min:0', 'max:100'],
            'valor_inscripcion' => ['required', 'numeric', 'min:0', 'max:9999'],
        ], [
            'nombre.required' => 'Escribe el nombre del campeonato.',
            'nombre.unique' => 'Ya existe un campeonato con ese nombre.',
            'nombre.max' => 'El nombre es muy largo (máximo 100 letras).',
            'precio_amarilla.required' => 'Escribe el valor de la tarjeta amarilla.',
            'precio_amarilla.numeric' => 'El valor de la amarilla debe ser un número.',
            'precio_roja.required' => 'Escribe el valor de la tarjeta roja.',
            'precio_roja.numeric' => 'El valor de la roja debe ser un número.',
            'valor_inscripcion.required' => 'Escribe el valor de la inscripción por equipo (puede ser 0).',
            'valor_inscripcion.numeric' => 'El valor de la inscripción debe ser un número.',
            'valor_inscripcion.min' => 'El valor de la inscripción no puede ser negativo.',
            'valor_inscripcion.max' => 'El valor de la inscripción es demasiado alto.',
        ]);

        // No se puede bajar la inscripción por debajo de lo que un equipo ya pagó.
        if ($campeonato) {
            $maxPagado = (float) $campeonato->equipos()->max('valor_pagado');

            if ((float) $datos['valor_inscripcion'] < $maxPagado) {
                throw ValidationException::withMessages([
                    'valor_inscripcion' => 'No puede ser menor a $'.number_format($maxPagado, 2).': hay un equipo que ya pagó ese monto.',
                ]);
            }
        }

        return $datos;
    }

    private function slugUnico(string $nombre): string
    {
        $base = Str::slug($nombre) ?: 'campeonato';
        $slug = $base;
        $n = 2;

        while (Campeonato::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }
}
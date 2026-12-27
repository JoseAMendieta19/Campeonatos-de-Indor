<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EquipoController extends Controller
{
    public function index(Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->withCount('jugadores')->orderBy('nombre')->get();
        $porCobrar = $equipos->where('inscripcion_pagada', false)->sum('valor_inscripcion');

        return view('admin.equipos.index', compact('campeonato', 'equipos', 'porCobrar'));
    }

    public function create(Campeonato $campeonato)
    {
        // Sugerimos el valor del último equipo inscrito, porque casi siempre es el mismo.
        $sugerido = $campeonato->equipos()->latest('id')->value('valor_inscripcion') ?? 0;
        $equipo = new Equipo(['valor_inscripcion' => $sugerido]);

        return view('admin.equipos.crear', compact('campeonato', 'equipo'));
    }

    public function store(Request $request, Campeonato $campeonato)
    {
        $datos = $this->validar($request, $campeonato);
        $datos['inscripcion_pagada'] = $request->boolean('inscripcion_pagada');

        $campeonato->equipos()->create($datos);

        return redirect()->route('admin.equipos.index', $campeonato)->with('ok', 'Equipo inscrito.');
    }

    public function edit(Equipo $equipo)
    {
        $campeonato = $equipo->campeonato;

        return view('admin.equipos.editar', compact('campeonato', 'equipo'));
    }

    public function update(Request $request, Equipo $equipo)
    {
        $datos = $this->validar($request, $equipo->campeonato, $equipo);
        $datos['inscripcion_pagada'] = $request->boolean('inscripcion_pagada');

        $equipo->update($datos);

        return redirect()->route('admin.equipos.index', $equipo->campeonato)->with('ok', 'Cambios guardados.');
    }

    private function validar(Request $request, Campeonato $campeonato, ?Equipo $equipo = null): array
    {
        return $request->validate([
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('equipos', 'nombre')->where('campeonato_id', $campeonato->id)->ignore($equipo),
            ],
            'dt_nombre' => ['required', 'string', 'max:100'],
            'dt_fecha_nacimiento' => ['required', 'date', 'before:-15 years', 'after:-90 years'],
            'valor_inscripcion' => ['required', 'numeric', 'min:0', 'max:9999'],
            'desempate' => ['nullable', 'integer', 'min:1', 'max:99'],
        ], [
            'nombre.required' => 'Escribe el nombre del equipo.',
            'nombre.unique' => 'Ya hay un equipo con ese nombre en este campeonato.',
            'dt_fecha_nacimiento.required' => 'Escribe la fecha de nacimiento del DT.',
            'dt_fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'dt_fecha_nacimiento.before' => 'El DT debe tener al menos 15 años.',
            'dt_fecha_nacimiento.after' => 'Esa fecha de nacimiento parece demasiado antigua.',
            'valor_inscripcion.required' => 'Escribe el valor de la inscripción (puede ser 0).',
            'valor_inscripcion.numeric' => 'El valor de la inscripción debe ser un número.',
            'desempate.integer' => 'El orden de desempate debe ser un número entero.',
        ]);
    }
}
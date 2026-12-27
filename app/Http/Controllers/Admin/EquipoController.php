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
        $equipos = $campeonato->equipos()->orderBy('nombre')->get();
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
            'dt_edad' => ['required', 'integer', 'min:15', 'max:99'],
            'valor_inscripcion' => ['required', 'numeric', 'min:0', 'max:9999'],
        ], [
            'nombre.required' => 'Escribe el nombre del equipo.',
            'nombre.unique' => 'Ya hay un equipo con ese nombre en este campeonato.',
            'dt_nombre.required' => 'Escribe el nombre del DT.',
            'dt_edad.required' => 'Escribe la edad del DT.',
            'dt_edad.integer' => 'La edad debe ser un número entero.',
            'dt_edad.min' => 'La edad del DT parece muy baja.',
            'valor_inscripcion.required' => 'Escribe el valor de la inscripción (puede ser 0).',
            'valor_inscripcion.numeric' => 'El valor de la inscripción debe ser un número.',
        ]);
    }
}
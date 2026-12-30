<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
        $equipo = new Equipo();

        return view('admin.equipos.crear', compact('campeonato', 'equipo'));
    }

    public function store(Request $request, Campeonato $campeonato)
    {
        $datos = $this->validar($request, $campeonato);
        $datos['inscripcion_pagada'] = $request->boolean('inscripcion_pagada');
        $datos['valor_inscripcion'] = $campeonato->valor_inscripcion;

        [$datos] = $this->procesarImagenes($request, $datos);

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

        [$datos, $borrar] = $this->procesarImagenes($request, $datos, $equipo);

        $equipo->update($datos);

        // Las imágenes viejas se borran del disco solo cuando la base de datos ya se actualizó.
        if ($borrar) {
            Storage::disk('public')->delete($borrar);
        }

        return redirect()->route('admin.equipos.index', $equipo->campeonato)->with('ok', 'Cambios guardados.');
    }

    /**
     * Guarda el escudo y la foto del DT (si se subieron) o los quita (si se marcó "quitar").
     * Devuelve los datos listos para guardar y la lista de archivos viejos que hay que borrar.
     */
    private function procesarImagenes(Request $request, array $datos, ?Equipo $equipo = null): array
    {
        $borrar = [];

        foreach (['escudo' => 'escudos', 'dt_foto' => 'dt-fotos'] as $campo => $carpeta) {
            unset($datos[$campo]);
            $actual = $equipo?->{$campo};

            if ($request->hasFile($campo)) {
                $datos[$campo] = $request->file($campo)->store($carpeta, 'public');

                if ($actual) {
                    $borrar[] = $actual;
                }
            } elseif ($request->boolean('quitar_'.$campo)) {
                $datos[$campo] = null;

                if ($actual) {
                    $borrar[] = $actual;
                }
            }
        }

        return [$datos, $borrar];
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
            'desempate' => ['nullable', 'integer', 'min:1', 'max:99'],
            'escudo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'dt_foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'nombre.required' => 'Escribe el nombre del equipo.',
            'nombre.unique' => 'Ya hay un equipo con ese nombre en este campeonato.',
            'dt_fecha_nacimiento.required' => 'Escribe la fecha de nacimiento del DT.',
            'dt_fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'dt_fecha_nacimiento.before' => 'El DT debe tener al menos 15 años.',
            'dt_fecha_nacimiento.after' => 'Esa fecha de nacimiento parece demasiado antigua.',
            'desempate.integer' => 'El orden de desempate debe ser un número entero.',
            'escudo.image' => 'El escudo debe ser una imagen.',
            'escudo.mimes' => 'El escudo debe ser JPG, PNG o WEBP.',
            'escudo.max' => 'El escudo pesa demasiado (máximo 2 MB).',
            'escudo.uploaded' => 'No se pudo subir el escudo. Revisa que pese menos de 2 MB.',
            'dt_foto.image' => 'La foto del DT debe ser una imagen.',
            'dt_foto.mimes' => 'La foto del DT debe ser JPG, PNG o WEBP.',
            'dt_foto.max' => 'La foto del DT pesa demasiado (máximo 2 MB).',
            'dt_foto.uploaded' => 'No se pudo subir la foto del DT. Revisa que pese menos de 2 MB.',
        ]);
    }
}
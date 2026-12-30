<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campeonato;
use App\Models\Equipo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

class EquipoController extends Controller
{
    public function index(Campeonato $campeonato)
    {
        $equipos = $campeonato->equipos()->withCount('jugadores')->orderBy('nombre')->get();
        $porCobrar = $equipos->sum(fn ($equipo) => $equipo->debe);

        return view('admin.equipos.index', compact('campeonato', 'equipos', 'porCobrar'));
    }

    public function create(Campeonato $campeonato)
    {
        if ($bloqueo = $this->bloqueoInscripcion($campeonato)) {
            return $bloqueo;
        }

        $equipo = new Equipo();

        return view('admin.equipos.crear', compact('campeonato', 'equipo'));
    }

    public function store(Request $request, Campeonato $campeonato)
    {
        if ($bloqueo = $this->bloqueoInscripcion($campeonato)) {
            return $bloqueo;
        }

        $datos = $this->validar($request, $campeonato);
        $datos['valor_inscripcion'] = $campeonato->valor_inscripcion;
        $datos = $this->aplicarPago($datos, $campeonato);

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
        $datos = $this->aplicarPago($datos, $equipo->campeonato);

        [$datos, $borrar] = $this->procesarImagenes($request, $datos, $equipo);

        $equipo->update($datos);

        // Las imágenes viejas se borran del disco solo cuando la base de datos ya se actualizó.
        if ($borrar) {
            Storage::disk('public')->delete($borrar);
        }

        return redirect()->route('admin.equipos.index', $equipo->campeonato)->with('ok', 'Cambios guardados.');
    }


        public function destroy(Equipo $equipo)
    {
        $campeonato = $equipo->campeonato;
        $volver = redirect()->route('admin.equipos.index', $campeonato);

        if ($campeonato->estado !== 'primera_fase') {
            return $volver->with('error', 'La primera fase ya se cerró: no se pueden eliminar equipos.');
        }

        if ($campeonato->fases()->exists()) {
            return $volver->with('error', 'El calendario ya está armado y este equipo tiene partidos. Primero elimina el calendario y luego podrás eliminar el equipo.');
        }

        // Se guardan las rutas de los archivos antes de borrar los registros.
        $archivos = $equipo->jugadores->pluck('foto')
            ->push($equipo->escudo)
            ->push($equipo->dt_foto)
            ->filter()
            ->all();

        DB::transaction(function () use ($equipo) {
            $equipo->jugadores()->delete();
            $equipo->delete();
        });

        if ($archivos) {
            Storage::disk('public')->delete($archivos);
        }

        return $volver->with('ok', 'Equipo eliminado.');
    }

    /**
     * Si ya no se puede inscribir (primera fase cerrada), devuelve la redirección con el aviso.
     */
    private function bloqueoInscripcion(Campeonato $campeonato)
    {
        if ($campeonato->estado !== 'primera_fase') {
            return redirect()->route('admin.equipos.index', $campeonato)
                ->with('error', 'La primera fase ya se cerró: no se pueden inscribir más equipos.');
        }

        return null;
    }

    /**
     * Deja el monto pagado como número y marca si la inscripción quedó pagada por completo.
     */
    private function aplicarPago(array $datos, Campeonato $campeonato): array
    {
        $pagado = round((float) ($datos['valor_pagado'] ?? 0), 2);

        $datos['valor_pagado'] = $pagado;
        $datos['inscripcion_pagada'] = $pagado >= round((float) $campeonato->valor_inscripcion, 2);

        return $datos;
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
        $costo = number_format((float) $campeonato->valor_inscripcion, 2, '.', '');

        return $request->validate([
            'nombre' => [
                'required', 'string', 'max:80',
                Rule::unique('equipos', 'nombre')->where('campeonato_id', $campeonato->id)->ignore($equipo),
            ],
            'dt_nombre' => ['required', 'string', 'max:100'],
            'dt_fecha_nacimiento' => ['required', 'date', 'before:-15 years', 'after:-90 years'],
            'valor_pagado' => ['nullable', 'numeric', 'min:0', 'max:'.$costo],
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
            'valor_pagado.numeric' => 'Lo pagado debe ser un número.',
            'valor_pagado.min' => 'Lo pagado no puede ser negativo.',
            'valor_pagado.max' => 'El equipo no puede pagar más de lo que cuesta la inscripción ($'.$costo.').',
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
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Jugador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class JugadorController extends Controller
{
    public function index(Equipo $equipo)
    {
        $jugadores = $equipo->jugadores()->orderBy('apellidos')->orderBy('nombres')->get();
        $porCategoria = $jugadores->countBy('categoria');

        return view('admin.jugadores.index', compact('equipo', 'jugadores', 'porCategoria'));
    }

    public function create(Equipo $equipo)
    {
        $jugador = new Jugador();

        return view('admin.jugadores.crear', compact('equipo', 'jugador'));
    }

    public function store(Request $request, Equipo $equipo)
    {
        $datos = $this->validar($request);
        unset($datos['foto']);

        if ($request->hasFile('foto')) {
            $datos['foto'] = $request->file('foto')->store('jugadores', 'public');
        }

        $equipo->jugadores()->create($datos);

        return redirect()->route('admin.jugadores.index', $equipo)->with('ok', 'Jugador inscrito.');
    }

    public function edit(Jugador $jugador)
    {
        $equipo = $jugador->equipo;

        return view('admin.jugadores.editar', compact('equipo', 'jugador'));
    }

    public function update(Request $request, Jugador $jugador)
    {
        $datos = $this->validar($request);
        unset($datos['foto']);

        if ($request->hasFile('foto')) {
            if ($jugador->foto) {
                Storage::disk('public')->delete($jugador->foto);
            }
            $datos['foto'] = $request->file('foto')->store('jugadores', 'public');
        }

        $jugador->update($datos);

        return redirect()->route('admin.jugadores.index', $jugador->equipo)->with('ok', 'Cambios guardados.');
    }

    public function destroy(Jugador $jugador)
    {
        $equipo = $jugador->equipo;

        $tieneHistorial = DB::table('goles')->where('jugador_id', $jugador->id)->exists()
            || DB::table('tarjetas')->where('jugador_id', $jugador->id)->exists();

        if ($tieneHistorial) {
            return redirect()->route('admin.jugadores.index', $equipo)
                ->with('error', 'No se puede borrar: ese jugador ya tiene goles o tarjetas registrados.');
        }

        if ($jugador->foto) {
            Storage::disk('public')->delete($jugador->foto);
        }

        $jugador->delete();

        return redirect()->route('admin.jugadores.index', $equipo)->with('ok', 'Jugador borrado.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:-14 years', 'after:-85 years'],
            'categoria' => ['required', Rule::in(array_keys(Jugador::CATEGORIAS))],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'nombres.required' => 'Escribe los nombres del jugador.',
            'apellidos.required' => 'Escribe los apellidos del jugador.',
            'fecha_nacimiento.required' => 'Escribe la fecha de nacimiento.',
            'fecha_nacimiento.date' => 'La fecha de nacimiento no es válida.',
            'fecha_nacimiento.before' => 'El jugador debe tener al menos 14 años.',
            'fecha_nacimiento.after' => 'Esa fecha de nacimiento parece demasiado antigua.',
            'categoria.required' => 'Elige la categoría.',
            'categoria.in' => 'Esa categoría no existe.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto pesa más de 4 MB. Usa una más liviana.',
            'foto.uploaded' => 'No se pudo subir la foto. Prueba con una más liviana.',
        ]);
    }
}
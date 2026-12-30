<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Equipo;
use App\Models\Jugador;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        if ($bloqueo = $this->bloqueoInscripcion($equipo)) {
            return $bloqueo;
        }

        $jugador = new Jugador();

        return view('admin.jugadores.crear', compact('equipo', 'jugador'));
    }

    public function store(Request $request, Equipo $equipo)
    {
        if ($bloqueo = $this->bloqueoInscripcion($equipo)) {
            return $bloqueo;
        }

        $datos = $this->validar($request, $equipo);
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
        $motivoNoBorrar = $this->motivoNoBorrar($jugador);

        return view('admin.jugadores.editar', compact('equipo', 'jugador', 'motivoNoBorrar'));
    }

    public function update(Request $request, Jugador $jugador)
    {
        $datos = $this->validar($request, $jugador->equipo, $jugador);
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

        if ($motivo = $this->motivoNoBorrar($jugador)) {
            return redirect()->route('admin.jugadores.index', $equipo)->with('error', $motivo);
        }

        if ($jugador->foto) {
            Storage::disk('public')->delete($jugador->foto);
        }

        $jugador->delete();

        return redirect()->route('admin.jugadores.index', $equipo)->with('ok', 'Jugador borrado.');
    }

    /**
     * Si la primera fase ya se cerró, no se inscriben jugadores.
     */
    private function bloqueoInscripcion(Equipo $equipo)
    {
        if ($equipo->campeonato->estado !== 'primera_fase') {
            return redirect()->route('admin.jugadores.index', $equipo)
                ->with('error', 'La primera fase ya se cerró: no se pueden inscribir más jugadores.');
        }

        return null;
    }

    /**
     * Devuelve el motivo por el que no se puede borrar al jugador, o null si sí se puede.
     */
    private function motivoNoBorrar(Jugador $jugador): ?string
    {
        if ($jugador->equipo->campeonato->estado !== 'primera_fase') {
            return 'La primera fase ya se cerró: no se pueden borrar jugadores.';
        }

        $tieneHistorial = DB::table('goles')->where('jugador_id', $jugador->id)->exists()
            || DB::table('tarjetas')->where('jugador_id', $jugador->id)->exists();

        if ($tieneHistorial) {
            return 'No se puede borrar: ese jugador ya tiene goles o tarjetas registrados.';
        }

        return null;
    }

    /**
     * Nombre completo "limpio" para comparar: sin tildes, en minúsculas y sin espacios de más.
     */
    private function clave(string $nombres, string $apellidos): string
    {
        return (string) Str::of($nombres.' '.$apellidos)->ascii()->lower()->squish();
    }

    /**
     * No puede haber dos jugadores con el mismo nombre y apellido en el campeonato.
     */
    private function revisarNombreRepetido(array $datos, Equipo $equipo, ?Jugador $jugador): void
    {
        $clave = $this->clave($datos['nombres'], $datos['apellidos']);

        $repetido = Jugador::with('equipo')
            ->whereHas('equipo', fn ($q) => $q->where('campeonato_id', $equipo->campeonato_id))
            ->when($jugador, fn ($q) => $q->whereKeyNot($jugador->id))
            ->get()
            ->first(fn ($otro) => $this->clave($otro->nombres, $otro->apellidos) === $clave);

        if ($repetido) {
            $mensaje = $repetido->equipo_id === $equipo->id
                ? 'Ya hay un jugador con ese nombre y apellido en este equipo.'
                : 'Ese jugador ya está inscrito en el equipo "'.$repetido->equipo->nombre.'".';

            throw ValidationException::withMessages(['nombres' => $mensaje]);
        }
    }

    private function validar(Request $request, Equipo $equipo, ?Jugador $jugador = null): array
    {
        $datos = $request->validate([
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:-14 years', 'after:-85 years'],
            'categoria' => ['required', Rule::in(array_keys(Jugador::CATEGORIAS))],
            'posicion' => ['required', Rule::in(array_keys(Jugador::POSICIONES))],
            'numero_camiseta' => [
                'required', 'integer', 'min:0', 'max:99',
                Rule::unique('jugadores', 'numero_camiseta')->where('equipo_id', $equipo->id)->ignore($jugador),
            ],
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
            'posicion.required' => 'Elige la posición del jugador.',
            'posicion.in' => 'Esa posición no existe.',
            'numero_camiseta.required' => 'Escribe el número de camiseta.',
            'numero_camiseta.integer' => 'El número de camiseta debe ser un número entero.',
            'numero_camiseta.min' => 'El número de camiseta debe estar entre 0 y 99.',
            'numero_camiseta.max' => 'El número de camiseta debe estar entre 0 y 99.',
            'numero_camiseta.unique' => 'Ese número ya lo usa otro jugador de este equipo.',
            'foto.image' => 'El archivo debe ser una imagen.',
            'foto.mimes' => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max' => 'La foto pesa más de 4 MB. Usa una más liviana.',
            'foto.uploaded' => 'No se pudo subir la foto. Prueba con una más liviana.',
        ]);

        $this->revisarNombreRepetido($datos, $equipo, $jugador);

        return $datos;
    }
}
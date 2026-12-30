<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Jugador extends Model
{
    public const CATEGORIAS = [
        'azul' => 'Azul',
        'z' => 'Z',
        'regular' => 'Regular',
        'bueno' => 'Bueno',
    ];

    public const POSICIONES = [
        'ARQ' => 'Arquero',
        'DEF' => 'Defensa',
        'MED' => 'Mediocampista',
        'DEL' => 'Delantero',
    ];

    protected $table = 'jugadores';

    protected $fillable = ['nombres', 'apellidos', 'fecha_nacimiento', 'categoria', 'posicion', 'numero_camiseta', 'foto'];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
        ];
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class);
    }

    public function goles(): HasMany
    {
        return $this->hasMany(Gol::class);
    }

    public function tarjetas(): HasMany
    {
        return $this->hasMany(Tarjeta::class);
    }

    protected function edad(): Attribute
    {
        return Attribute::get(fn () => $this->fecha_nacimiento?->age);
    }

    protected function nombreCompleto(): Attribute
    {
        return Attribute::get(fn () => $this->nombres.' '.$this->apellidos);
    }

    protected function iniciales(): Attribute
    {
        return Attribute::get(fn () => mb_strtoupper(mb_substr($this->nombres, 0, 1).mb_substr($this->apellidos, 0, 1)));
    }

    protected function grupoEdad(): Attribute
    {
        return Attribute::get(fn () => $this->edad >= 50 ? 'Cincuentón' : ($this->edad >= 40 ? 'Cuarentón' : null));
    }

    protected function categoriaNombre(): Attribute
    {
        return Attribute::get(fn () => self::CATEGORIAS[$this->categoria] ?? $this->categoria);
    }

    protected function posicionNombre(): Attribute
    {
        return Attribute::get(fn () => self::POSICIONES[$this->posicion] ?? null);
    }

    protected function urlFoto(): Attribute
    {
        return Attribute::get(fn () => $this->foto ? asset('storage/'.$this->foto) : null);
    }
}
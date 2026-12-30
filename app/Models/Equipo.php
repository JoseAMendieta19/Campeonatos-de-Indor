<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Equipo extends Model
{
    protected $fillable = [
        'nombre',
        'dt_nombre',
        'dt_fecha_nacimiento',
        'valor_inscripcion',
        'valor_pagado',
        'inscripcion_pagada',
        'desempate',
        'escudo',
        'dt_foto',
    ];

    protected function casts(): array
    {
        return [
            'dt_fecha_nacimiento' => 'date',
            'valor_inscripcion' => 'decimal:2',
            'valor_pagado' => 'decimal:2',
            'inscripcion_pagada' => 'boolean',
            'eliminado' => 'boolean',
        ];
    }

    public function campeonato(): BelongsTo
    {
        return $this->belongsTo(Campeonato::class);
    }

    public function jugadores(): HasMany
    {
        return $this->hasMany(Jugador::class);
    }

    protected function dtEdad(): Attribute
    {
        return Attribute::get(fn () => $this->dt_fecha_nacimiento?->age);
    }

    protected function urlEscudo(): Attribute
    {
        return Attribute::get(fn () => $this->escudo ? asset('storage/'.$this->escudo) : null);
    }

    protected function urlDtFoto(): Attribute
    {
        return Attribute::get(fn () => $this->dt_foto ? asset('storage/'.$this->dt_foto) : null);
    }

    /**
     * Dos letras para el círculo que se muestra cuando el equipo no tiene escudo.
     */
    protected function iniciales(): Attribute
    {
        return Attribute::get(fn () => Str::of($this->nombre)
            ->explode(' ')
            ->filter()
            ->take(2)
            ->map(fn ($palabra) => Str::upper(Str::substr($palabra, 0, 1)))
            ->implode(''));
    }

    /**
     * Lo que todavía debe de la inscripción (nunca negativo).
     */
    protected function debe(): Attribute
    {
        return Attribute::get(fn () => max(0, round((float) $this->valor_inscripcion - (float) $this->valor_pagado, 2)));
    }

    /**
     * Deja la marca "inscripcion_pagada" de los equipos del campeonato de acuerdo con lo que pagaron.
     */
    public static function sincronizarPagadas(Campeonato $campeonato): void
    {
        $campeonato->equipos()->whereColumn('valor_pagado', '>=', 'valor_inscripcion')->update(['inscripcion_pagada' => true]);
        $campeonato->equipos()->whereColumn('valor_pagado', '<', 'valor_inscripcion')->update(['inscripcion_pagada' => false]);
    }
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipo extends Model
{
    protected $fillable = [
        'nombre',
        'dt_nombre',
        'dt_fecha_nacimiento',
        'valor_inscripcion',
        'inscripcion_pagada',
        'desempate',
    ];

    protected function casts(): array
    {
        return [
            'dt_fecha_nacimiento' => 'date',
            'valor_inscripcion' => 'decimal:2',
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
}
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Equipo extends Model
{
    protected $fillable = [
        'nombre',
        'dt_nombre',
        'dt_edad',
        'valor_inscripcion',
        'inscripcion_pagada',
    ];

    protected function casts(): array
    {
        return [
            'valor_inscripcion' => 'decimal:2',
            'inscripcion_pagada' => 'boolean',
            'eliminado' => 'boolean',
        ];
    }

    public function campeonato(): BelongsTo
    {
        return $this->belongsTo(Campeonato::class);
    }
}
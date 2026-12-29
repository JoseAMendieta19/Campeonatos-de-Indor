<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campeonato extends Model
{
    protected $fillable = ['nombre', 'slug', 'precio_amarilla', 'precio_roja', 'valor_inscripcion'];

    protected function casts(): array
    {
        return [
            'precio_amarilla' => 'decimal:2',
            'precio_roja' => 'decimal:2',
            'valor_inscripcion' => 'decimal:2',
        ];
    }

    public function equipos(): HasMany
    {
        return $this->hasMany(Equipo::class);
    }

    public function fases(): HasMany
    {
        return $this->hasMany(Fase::class);
    }
}
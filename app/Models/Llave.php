<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Llave extends Model
{
    protected $fillable = ['posicion', 'penales_a', 'penales_b'];

    public function fase(): BelongsTo
    {
        return $this->belongsTo(Fase::class);
    }

    public function equipoA(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_a_id');
    }

    public function equipoB(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'equipo_b_id');
    }

    public function ganador(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'ganador_id');
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class);
    }
}
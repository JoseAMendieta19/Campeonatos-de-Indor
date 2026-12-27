<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tarjeta extends Model
{
    protected $fillable = ['jugador_id', 'tipo', 'valor', 'pagada', 'partidos_suspension'];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'pagada' => 'boolean',
        ];
    }

    public function partido(): BelongsTo
    {
        return $this->belongsTo(Partido::class);
    }

    public function jugador(): BelongsTo
    {
        return $this->belongsTo(Jugador::class);
    }
}
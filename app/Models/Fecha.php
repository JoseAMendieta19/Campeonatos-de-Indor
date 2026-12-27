<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fecha extends Model
{
    protected $fillable = ['numero', 'etiqueta', 'publicada'];

    protected function casts(): array
    {
        return [
            'publicada' => 'boolean',
        ];
    }

    public function fase(): BelongsTo
    {
        return $this->belongsTo(Fase::class);
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class);
    }
}
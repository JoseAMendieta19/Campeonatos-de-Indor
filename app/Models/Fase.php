<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fase extends Model
{
    protected $fillable = ['nombre', 'tipo', 'orden', 'ida_vuelta'];

    protected function casts(): array
    {
        return [
            'ida_vuelta' => 'boolean',
        ];
    }

    public function campeonato(): BelongsTo
    {
        return $this->belongsTo(Campeonato::class);
    }

    public function fechas(): HasMany
    {
        return $this->hasMany(Fecha::class);
    }
}
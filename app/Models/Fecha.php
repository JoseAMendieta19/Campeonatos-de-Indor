<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fecha extends Model
{
    protected $fillable = ['numero', 'etiqueta'];

    public function fase(): BelongsTo
    {
        return $this->belongsTo(Fase::class);
    }

    public function partidos(): HasMany
    {
        return $this->hasMany(Partido::class);
    }

    /**
     * "Fecha 3" en la primera fase; "Semifinal · Ida" en las eliminatorias.
     */
    protected function titulo(): Attribute
    {
        return Attribute::get(function () {
            if ($this->fase->tipo === 'liga') {
                return 'Fecha '.$this->numero;
            }

            return $this->fase->nombre.($this->etiqueta ? ' · '.$this->etiqueta : '');
        });
    }
}
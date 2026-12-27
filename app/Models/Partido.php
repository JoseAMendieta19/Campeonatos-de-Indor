<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Partido extends Model
{
    protected $fillable = [
        'local_id',
        'visitante_id',
        'dia',
        'hora',
        'publicado',
        'goles_local',
        'goles_visitante',
        'estado',
        'equipo_ausente_id',
    ];

    protected function casts(): array
    {
        return [
            'dia' => 'date',
            'publicado' => 'boolean',
        ];
    }

    public function fecha(): BelongsTo
    {
        return $this->belongsTo(Fecha::class);
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'local_id');
    }

    public function visitante(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'visitante_id');
    }

    public function goles(): HasMany
    {
        return $this->hasMany(Gol::class);
    }

    public function tarjetas(): HasMany
    {
        return $this->hasMany(Tarjeta::class);
    }

    public function yaSeJugo(): bool
    {
        return $this->goles_local !== null || $this->estado !== 'programado';
    }

    protected function etiquetaFecha(): Attribute
    {
        return Attribute::get(function () {
            $fecha = $this->fecha;

            if ($fecha->fase->tipo === 'liga') {
                return 'Fecha '.$fecha->numero;
            }

            return $fecha->fase->nombre.($fecha->etiqueta ? ' · '.$fecha->etiqueta : '');
        });
    }
}
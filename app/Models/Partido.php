<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Partido extends Model
{
    protected $fillable = [
        'local_id',
        'visitante_id',
        'dia',
        'hora',
        'goles_local',
        'goles_visitante',
        'estado',
        'equipo_ausente_id',
    ];

    protected function casts(): array
    {
        return [
            'dia' => 'date',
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

    public function yaSeJugo(): bool
    {
        return $this->goles_local !== null || $this->estado !== 'programado';
    }
}
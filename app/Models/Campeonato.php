<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Campeonato extends Model
{
    protected $fillable = ['nombre', 'slug', 'precio_amarilla', 'precio_roja'];

    protected function casts(): array
    {
        return [
            'precio_amarilla' => 'decimal:2',
            'precio_roja' => 'decimal:2',
        ];
    }
}
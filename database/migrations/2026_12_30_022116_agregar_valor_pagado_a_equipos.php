<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->decimal('valor_pagado', 8, 2)->default(0);
        });

        // Los equipos que estaban marcados como pagados quedan con el monto completo.
        DB::table('equipos')->where('inscripcion_pagada', true)->update(['valor_pagado' => DB::raw('valor_inscripcion')]);
    }

    public function down(): void
    {
        Schema::table('equipos', function (Blueprint $table) {
            $table->dropColumn('valor_pagado');
        });
    }
};
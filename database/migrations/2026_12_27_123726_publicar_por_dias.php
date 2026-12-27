<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('partidos', function (Blueprint $table) {
            $table->boolean('publicado')->default(false)->after('hora');
        });

        // Lo que ya estaba publicado por fecha sigue publicado.
        DB::table('partidos')
            ->whereIn('fecha_id', DB::table('fechas')->where('publicada', true)->select('id'))
            ->update(['publicado' => true]);

        Schema::table('fechas', function (Blueprint $table) {
            $table->dropColumn('publicada');
        });
    }

    public function down(): void
    {
        Schema::table('fechas', function (Blueprint $table) {
            $table->boolean('publicada')->default(false);
        });

        Schema::table('partidos', function (Blueprint $table) {
            $table->dropColumn('publicado');
        });
    }
};
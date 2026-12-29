<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campeonatos', function (Blueprint $table) {
            $table->decimal('valor_inscripcion', 8, 2)->default(0);
        });

        // Los campeonatos que ya existen toman el valor de su primer equipo, y todos sus equipos quedan igual.
        foreach (DB::table('campeonatos')->pluck('id') as $id) {
            $valor = DB::table('equipos')->where('campeonato_id', $id)->orderBy('id')->value('valor_inscripcion');

            if ($valor !== null) {
                DB::table('campeonatos')->where('id', $id)->update(['valor_inscripcion' => $valor]);
                DB::table('equipos')->where('campeonato_id', $id)->update(['valor_inscripcion' => $valor]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('campeonatos', function (Blueprint $table) {
            $table->dropColumn('valor_inscripcion');
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jugadores', function (Blueprint $table) {
            // Nulos para que los jugadores que ya existen sigan funcionando.
            $table->string('posicion', 3)->nullable();
            $table->unsignedTinyInteger('numero_camiseta')->nullable();

            // Un número no se repite dentro del mismo equipo (los vacíos no cuentan).
            $table->unique(['equipo_id', 'numero_camiseta']);
        });
    }

    public function down(): void
    {
        Schema::table('jugadores', function (Blueprint $table) {
            $table->dropUnique(['equipo_id', 'numero_camiseta']);
            $table->dropColumn(['posicion', 'numero_camiseta']);
        });
    }
};
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('partidos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fecha_id')->constrained('fechas')->cascadeOnDelete();
            $table->foreignId('llave_id')->nullable()->constrained('llaves')->nullOnDelete();
            $table->foreignId('local_id')->constrained('equipos');
            $table->foreignId('visitante_id')->constrained('equipos');
            $table->time('hora')->nullable();
            $table->unsignedTinyInteger('goles_local')->nullable();
            $table->unsignedTinyInteger('goles_visitante')->nullable();
            $table->string('estado')->default('programado');
            $table->foreignId('equipo_ausente_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('partidos');
    }
};

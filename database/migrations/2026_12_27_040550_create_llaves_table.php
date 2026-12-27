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
        Schema::create('llaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fase_id')->constrained('fases')->cascadeOnDelete();
            $table->unsignedTinyInteger('posicion');
            $table->foreignId('equipo_a_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->foreignId('equipo_b_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->foreignId('ganador_id')->nullable()->constrained('equipos')->nullOnDelete();
            $table->unsignedTinyInteger('penales_a')->nullable();
            $table->unsignedTinyInteger('penales_b')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('llaves');
    }
};

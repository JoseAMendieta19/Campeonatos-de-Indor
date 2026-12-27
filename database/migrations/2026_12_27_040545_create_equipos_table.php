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
        Schema::create('equipos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('campeonato_id')->constrained('campeonatos')->cascadeOnDelete();
            $table->string('nombre');
            $table->string('dt_nombre')->nullable();
            $table->unsignedTinyInteger('dt_edad')->nullable();
            $table->decimal('valor_inscripcion', 8, 2)->default(0);
            $table->boolean('inscripcion_pagada')->default(false);
            $table->unsignedTinyInteger('no_presentaciones')->default(0);
            $table->boolean('eliminado')->default(false);
            $table->timestamps();
            $table->unique(['campeonato_id', 'nombre']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('equipos');
    }
};

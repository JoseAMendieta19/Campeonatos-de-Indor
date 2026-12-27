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
        Schema::create('campeonatos', function (Blueprint $table) {
            $table->id();
            $table->string('nombre');
            $table->string('slug')->unique();
            $table->string('estado')->default('primera_fase');
            $table->unsignedTinyInteger('cupos_directos')->nullable();
            $table->unsignedTinyInteger('cupos_playoff')->nullable();
            $table->unsignedTinyInteger('cupos_eliminados')->nullable();
            $table->decimal('precio_amarilla', 8, 2)->default(0.50);
            $table->decimal('precio_roja', 8, 2)->default(1.00);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('campeonatos');
    }
};

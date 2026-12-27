<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('jugadores', function (Blueprint $table) {
            $table->date('fecha_nacimiento')->nullable()->after('apellidos');
            $table->dropColumn('edad');
        });

        Schema::table('equipos', function (Blueprint $table) {
            $table->date('dt_fecha_nacimiento')->nullable()->after('dt_nombre');
            $table->dropColumn('dt_edad');
        });
    }

    public function down(): void
    {
        Schema::table('jugadores', function (Blueprint $table) {
            $table->unsignedTinyInteger('edad')->default(0);
            $table->dropColumn('fecha_nacimiento');
        });

        Schema::table('equipos', function (Blueprint $table) {
            $table->unsignedTinyInteger('dt_edad')->nullable();
            $table->dropColumn('dt_fecha_nacimiento');
        });
    }
};
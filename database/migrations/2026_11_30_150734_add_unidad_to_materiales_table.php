<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Unidad de venta de cada material. La piedra rajón siempre fue por metro
     * cuadrado (se había cargado como metro cúbico por error); el precio no cambia.
     */
    public function up(): void
    {
        Schema::table('materiales', function (Blueprint $table) {
            $table->string('unidad', 2)->default('m3')->after('nombre');
        });

        DB::table('materiales')->where('nombre', 'like', 'Piedra raj%n')->update(['unidad' => 'm2']);
    }

    public function down(): void
    {
        Schema::table('materiales', function (Blueprint $table) {
            $table->dropColumn('unidad');
        });
    }
};

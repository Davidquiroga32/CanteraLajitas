<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada frente de trabajo lleva su propio consecutivo: Mina La Vaca y Mina
     * Cantera Lajitas pueden tener cada una su remisión 000001.
     */
    public function up(): void
    {
        Schema::table('remisiones', function (Blueprint $table) {
            $table->unique(['frente_id', 'numero']);
            $table->dropUnique(['numero']);
        });
    }

    public function down(): void
    {
        Schema::table('remisiones', function (Blueprint $table) {
            $table->unique('numero');
            $table->dropUnique(['frente_id', 'numero']);
        });
    }
};

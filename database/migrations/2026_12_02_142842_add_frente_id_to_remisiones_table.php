<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada remisión pertenece a un frente de trabajo. Las remisiones anteriores se
     * imprimían con el título minero IGU-10411, que es de Mina Cantera Lajitas.
     */
    public function up(): void
    {
        Schema::table('remisiones', function (Blueprint $table) {
            $table->foreignId('frente_id')->nullable()->after('numero')->constrained('frentes');
            $table->index(['frente_id', 'emitida_en']);
        });

        $canteraLajitas = DB::table('frentes')->where('nombre', 'Mina Cantera Lajitas')->value('id');

        DB::table('remisiones')->whereNull('frente_id')->update(['frente_id' => $canteraLajitas]);
    }

    public function down(): void
    {
        // En MySQL la llave foránea usa el índice: primero se quita la llave.
        Schema::table('remisiones', function (Blueprint $table) {
            $table->dropForeign(['frente_id']);
        });

        Schema::table('remisiones', function (Blueprint $table) {
            $table->dropIndex(['frente_id', 'emitida_en']);
            $table->dropColumn('frente_id');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Un comprador eliminado sale del directorio, pero sus remisiones y movimientos
     * de cartera conservan su nombre y documento.
     */
    public function up(): void
    {
        Schema::table('compradores', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('compradores', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};

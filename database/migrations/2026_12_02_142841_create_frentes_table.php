<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Frentes de trabajo de la empresa. Cada uno tiene su título minero y su
     * licencia ambiental, que salen impresos en la remisión.
     */
    public function up(): void
    {
        Schema::create('frentes', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 80)->unique();
            $table->string('telefonos', 120);
            $table->string('legal', 255);
            $table->unsignedTinyInteger('orden')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        $ahora = now();

        DB::table('frentes')->insert([
            [
                'nombre' => 'Mina Cantera Lajitas',
                'telefonos' => '311 553 0540 - 315 319 9366 - 317 370 3814',
                'legal' => 'Contrato de concesión Placa Minera IGU-10411 - Agencia Nacional de Minería / Lic. Ambiental No. 205 Corporación CDA',
                'orden' => 1,
                'activo' => true,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
            [
                'nombre' => 'Mina La Vaca',
                'telefonos' => '315 319 9366 - 311 553 0540 - 317 370 3814',
                'legal' => 'Contrato de concesión Placa Minera IJH-10531 - Agencia Nacional de Minería / Lic. Ambiental No. 388 Corporación CDA',
                'orden' => 2,
                'activo' => true,
                'created_at' => $ahora,
                'updated_at' => $ahora,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('frentes');
    }
};

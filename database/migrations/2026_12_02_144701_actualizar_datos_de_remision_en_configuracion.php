<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Datos guardados al instalar que cambiaron: el nombre va sin puntos (SAS), el
     * formato pasa a versión 04 aprobada el 05-ENE-2027, y la mina, los teléfonos y
     * el texto legal ahora son de cada frente de trabajo.
     */
    public function up(): void
    {
        $ahora = now();

        foreach ([
            'empresa_nombre' => 'CANTERA LAJITAS SAS',
            'remision_version' => '04',
            'remision_aprobado' => '05-ENE-2027',
        ] as $clave => $valor) {
            DB::table('configuracion')->updateOrInsert(['clave' => $clave], ['valor' => $valor, 'updated_at' => $ahora]);
        }

        DB::table('configuracion')
            ->whereIn('clave', ['empresa_mina', 'empresa_telefonos', 'remision_legal', 'remision_codigo'])
            ->delete();
    }

    public function down(): void
    {
        // Los valores anteriores no se restauran: el formato impreso ya cambió.
    }
};

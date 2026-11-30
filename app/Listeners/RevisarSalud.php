<?php

namespace App\Listeners;

use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Chequeo de salud de /up, que vigila UptimeRobot: si la base de datos no responde
 * o el disco se está llenando, /up responde con error y llega la alerta por correo.
 */
class RevisarSalud
{
    public function handle(DiagnosingHealth $evento): void
    {
        DB::select('select 1');

        $total = disk_total_space(storage_path());
        $libre = disk_free_space(storage_path());

        if ($total && $libre !== false && $libre / $total < (float) config('app.disco_libre_minimo')) {
            throw new RuntimeException('Queda poco espacio en el disco del servidor.');
        }
    }
}

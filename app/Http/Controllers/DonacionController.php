<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarTopeDonacionesRequest;
use App\Models\Auditoria;
use App\Models\Configuracion;
use App\Support\Formato;
use App\Support\TopeDonaciones;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Donaciones: tope mensual que fija el administrador, cuánto se ha donado en el
 * mes y las remisiones de donación.
 */
class DonacionController extends Controller
{
    public function index(Request $request): View
    {
        $mes = $this->mesPedido($request->query('mes'));

        return view('donaciones.index', [
            'resumen' => TopeDonaciones::delMes($mes),
            'remisiones' => TopeDonaciones::remisiones($mes)
                ->with(['frente', 'comprador', 'vendedor', 'lineas.material'])
                ->latest('emitida_en')
                ->latest('id')
                ->get(),
            'mes' => $mes,
            'esMesActual' => $mes->isSameMonth(now()),
        ]);
    }

    public function actualizarTope(ActualizarTopeDonacionesRequest $request): RedirectResponse
    {
        $antes = TopeDonaciones::delMes()->tope;
        $nuevo = $request->validated('tope') ? (int) $request->validated('tope') : null;

        Configuracion::guardar(TopeDonaciones::CLAVE, $nuevo ? (string) $nuevo : null);

        if ($antes !== $nuevo) {
            Auditoria::registrar('donaciones.tope', null, ['antes' => $antes, 'despues' => $nuevo]);
        }

        return to_route('donaciones.index')->with('ok', $nuevo
            ? 'Tope mensual de donaciones: '.Formato::dinero($nuevo).'.'
            : 'Se quitó el tope mensual de donaciones.');
    }

    /**
     * Mes de "?mes=2026-11"; si no viene o no es válido, el mes actual. No se aceptan meses futuros.
     */
    private function mesPedido(mixed $valor): CarbonImmutable
    {
        $actual = CarbonImmutable::now()->startOfMonth();

        if (! is_string($valor) || ! preg_match('/^\d{4}-\d{2}$/', $valor)) {
            return $actual;
        }

        $mes = CarbonImmutable::createFromFormat('!Y-m', $valor);

        return $mes && $mes->lte($actual) && $mes->year >= 2000 ? $mes->startOfMonth() : $actual;
    }
}

<?php

namespace App\Support;

use App\Enums\FormaPago;
use App\Models\Configuracion;
use App\Models\Remision;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

/**
 * Tope mensual de donaciones que fija el administrador. Superarlo no bloquea
 * nada: solo avisa al emitir una donación para que el administrador le cuente al dueño.
 */
class TopeDonaciones
{
    public const CLAVE = 'donaciones_tope_mensual';

    /**
     * @param  int|null  $tope  Pesos por mes; null si no hay tope.
     * @param  int  $donado  Valor donado en el mes (sin anuladas).
     */
    public function __construct(
        public readonly ?int $tope,
        public readonly int $donado,
        public readonly CarbonImmutable $mes,
    ) {}

    public static function delMes(?CarbonInterface $mes = null): self
    {
        $mes = CarbonImmutable::parse($mes ?? now())->startOfMonth();
        $tope = (int) Configuracion::valor(self::CLAVE);

        return new self(
            $tope > 0 ? $tope : null,
            (int) self::remisiones($mes)->sum('total'),
            $mes,
        );
    }

    /**
     * Donaciones emitidas (no anuladas) en el mes.
     *
     * @return Builder<Remision>
     */
    public static function remisiones(CarbonInterface $mes): Builder
    {
        $inicio = CarbonImmutable::parse($mes)->startOfMonth();

        return Remision::query()
            ->emitidas()
            ->where('forma_pago', FormaPago::Donacion)
            ->whereBetween('emitida_en', [$inicio, $inicio->endOfMonth()]);
    }

    public function tieneTope(): bool
    {
        return $this->tope !== null;
    }

    public function superado(): bool
    {
        return $this->tieneTope() && $this->donado > $this->tope;
    }

    /**
     * Lo que falta para llegar al tope (0 si ya se pasó).
     */
    public function disponible(): int
    {
        return $this->tieneTope() ? max(0, $this->tope - $this->donado) : 0;
    }

    /**
     * Cuánto se pasó del tope (0 si no se ha pasado).
     */
    public function exceso(): int
    {
        return $this->tieneTope() ? max(0, $this->donado - $this->tope) : 0;
    }

    /**
     * Porcentaje usado del tope, para la barra (puede pasar de 100).
     */
    public function porcentaje(): float
    {
        return $this->tieneTope() ? round($this->donado / $this->tope * 100, 1) : 0.0;
    }
}

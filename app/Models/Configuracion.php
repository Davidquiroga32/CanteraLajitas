<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Datos de la empresa y del formato de remisión, editables por el administrador.
 */
#[Table('configuracion')]
#[Fillable(['clave', 'valor'])]
class Configuracion extends Model
{
    /**
     * Valores por defecto (datos del talonario físico actual).
     *
     * @var array<string, string>
     */
    public const DEFAULTS = [
        'empresa_nombre' => 'CANTERA LAJITAS SAS',
        'empresa_nit' => '900.897.394-0',
        'empresa_direccion' => 'Calle 27 # 23-49 Barrio San Jorge 1',
        'remision_titulo' => 'REMISIÓN DE COMPRA',
        'remision_version' => '04',
        'remision_aprobado' => '05-ENE-2027',
        'remision_numero_inicial' => '1',
        'remision_copias' => '3',
        'retefuente_porcentaje' => '2.5',
        'reteica_por_mil' => '10',
    ];

    public static function valor(string $clave): ?string
    {
        return static::query()->where('clave', $clave)->value('valor') ?? (self::DEFAULTS[$clave] ?? null);
    }

    /**
     * Todos los valores (los guardados reemplazan a los de por defecto).
     *
     * @return array<string, string|null>
     */
    public static function todas(): array
    {
        return [...self::DEFAULTS, ...static::query()->pluck('valor', 'clave')->all()];
    }

    public static function guardar(string $clave, ?string $valor): void
    {
        static::query()->updateOrCreate(['clave' => $clave], ['valor' => $valor]);
    }
}

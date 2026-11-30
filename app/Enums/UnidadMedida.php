<?php

namespace App\Enums;

/**
 * Unidad en que se vende cada material. Casi todos van por metro cúbico;
 * la piedra rajón se vende por metro cuadrado.
 */
enum UnidadMedida: string
{
    case MetroCubico = 'm3';
    case MetroCuadrado = 'm2';

    /**
     * Símbolo corto para cantidades y precios: "m³" o "m²".
     */
    public function simbolo(): string
    {
        return match ($this) {
            self::MetroCubico => 'm³',
            self::MetroCuadrado => 'm²',
        };
    }

    /**
     * Nombre en plural para etiquetas: "Metros cúbicos" o "Metros cuadrados".
     */
    public function nombre(): string
    {
        return match ($this) {
            self::MetroCubico => 'Metros cúbicos',
            self::MetroCuadrado => 'Metros cuadrados',
        };
    }
}

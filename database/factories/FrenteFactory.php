<?php

namespace Database\Factories;

use App\Models\Frente;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Las migraciones ya crean los dos frentes reales (Mina Cantera Lajitas y Mina La Vaca);
 * esta fábrica es para frentes adicionales en pruebas.
 *
 * @extends Factory<Frente>
 */
class FrenteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'nombre' => 'Mina '.fake()->unique()->lastName(),
            'telefonos' => '300 000 0000',
            'legal' => 'Contrato de concesión Placa Minera '.strtoupper(fake()->bothify('???-#####')),
            'orden' => 9,
            'activo' => true,
        ];
    }
}

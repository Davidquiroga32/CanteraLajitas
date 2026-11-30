<?php

namespace Tests\Feature;

use App\Enums\UnidadMedida;
use App\Models\Material;
use App\Models\Remision;
use App\Models\RemisionLinea;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class UnidadMaterialTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_creates_material_sold_by_square_meter(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('materiales.store'), [
            'nombre' => 'Piedra rajón',
            'unidad' => 'm2',
            'precio_m3' => '120.000',
            'stock_m3' => 50,
            'stock_minimo_m3' => 10,
            'color' => '#7d6f5e',
        ])->assertRedirect(route('materiales.index'));

        $this->assertSame(UnidadMedida::MetroCuadrado, Material::query()->sole()->unidad);
    }

    public function test_rejects_unknown_unit(): void
    {
        $this->actingAs(User::factory()->admin()->create())->post(route('materiales.store'), [
            'nombre' => 'Piedra rajón',
            'unidad' => 'kg',
            'precio_m3' => 120_000,
            'stock_m3' => 50,
            'stock_minimo_m3' => 10,
            'color' => '#7d6f5e',
        ])->assertSessionHasErrors('unidad', errorBag: 'material');
    }

    public function test_printed_remision_shows_each_material_with_its_unit(): void
    {
        $remision = Remision::factory()->create();
        RemisionLinea::factory()->for($remision)->for(Material::factory()->porMetroCuadrado()->create(['nombre' => 'Piedra rajón']))->create(['cantidad_m3' => 8]);
        RemisionLinea::factory()->for($remision)->for(Material::factory()->create(['nombre' => 'Relleno']))->create(['cantidad_m3' => 12]);

        $this->actingAs(User::factory()->admin()->create())->get(route('remisiones.imprimir', $remision))
            ->assertSee('8 m²')
            ->assertSee('12 m³');
    }

    public function test_cubic_meter_totals_leave_out_square_meter_materials(): void
    {
        $remision = Remision::factory()->create();
        RemisionLinea::factory()->for($remision)->for(Material::factory()->porMetroCuadrado()->create())->create(['cantidad_m3' => 8]);
        RemisionLinea::factory()->for($remision)->for(Material::factory()->create())->create(['cantidad_m3' => 12]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('remisiones.index'));

        $this->assertSame(12.0, $response->viewData('totales')['m3']);
    }
}

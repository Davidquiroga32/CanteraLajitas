<?php

namespace Tests\Feature;

use App\Enums\EstadoRemision;
use App\Models\Comprador;
use App\Models\Configuracion;
use App\Models\Frente;
use App\Models\Material;
use App\Models\Remision;
use App\Models\User;
use App\Services\RemisionService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class FrenteTrabajoTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function frente(string $nombre): Frente
    {
        return Frente::query()->where('nombre', $nombre)->sole();
    }

    /**
     * @param  array<string, mixed>  $cambios
     * @return array<string, mixed>
     */
    private function datos(array $cambios = []): array
    {
        $material = Material::factory()->create(['stock_m3' => 50]);

        return [
            'comprador_id' => Comprador::factory()->create()->id,
            'lineas' => [['material_id' => $material->id, 'cantidad_m3' => '6']],
            'conductor' => 'Carlos Piñeros',
            'placa' => 'FBI 713',
            'maquina' => '938 G',
            'destino' => 'N/A',
            'forma_pago' => 'efectivo',
            ...$cambios,
        ];
    }

    public function test_new_remision_form_offers_both_work_fronts(): void
    {
        $this->actingAs(User::factory()->create())->get(route('remisiones.create'))
            ->assertOk()
            ->assertSee('Frente de trabajo')
            ->assertSee('Mina Cantera Lajitas')
            ->assertSee('Mina La Vaca');
    }

    public function test_remision_cannot_be_issued_without_choosing_a_work_front(): void
    {
        $this->actingAs(User::factory()->create())->post(route('remisiones.store'), $this->datos())
            ->assertSessionHasErrors('frente_id');

        $this->assertSame(0, Remision::query()->count());
    }

    public function test_inactive_work_front_cannot_be_chosen(): void
    {
        $cerrado = Frente::factory()->create(['activo' => false]);

        $this->actingAs(User::factory()->create())->post(route('remisiones.store'), $this->datos(['frente_id' => $cerrado->id]))
            ->assertSessionHasErrors('frente_id');
    }

    public function test_la_vaca_remision_prints_its_own_mining_title_and_license(): void
    {
        $vendedor = User::factory()->create();
        $this->actingAs($vendedor)->post(route('remisiones.store'), $this->datos(['frente_id' => $this->frente('Mina La Vaca')->id]));

        $remision = Remision::query()->sole();
        $this->assertTrue($remision->frente->is($this->frente('Mina La Vaca')));

        $this->get(route('remisiones.imprimir', $remision))
            ->assertSee('MINA LA VACA')
            ->assertSee('Placa Minera IJH-10531')
            ->assertSee('Lic. Ambiental No. 388')
            ->assertSee('315 319 9366 - 311 553 0540 - 317 370 3814')
            ->assertDontSee('IGU-10411');
    }

    public function test_sales_report_can_be_split_by_work_front_or_cover_the_whole_company(): void
    {
        $lajitas = $this->frente('Mina Cantera Lajitas');
        $laVaca = $this->frente('Mina La Vaca');
        Remision::factory()->for($lajitas)->create(['total' => 1_000_000]);
        Remision::factory()->for($laVaca)->create(['total' => 400_000]);
        Remision::factory()->for($laVaca)->create(['total' => 900_000, 'estado' => EstadoRemision::Anulada]);
        $admin = User::factory()->admin()->create();

        $soloLaVaca = $this->actingAs($admin)->get(route('reportes.index', ['rango' => 'mes', 'frente' => $laVaca->id]))->viewData('reporte');
        $this->assertSame(400_000, $soloLaVaca['ventas']['valor']);
        $this->assertSame(1, $soloLaVaca['anuladas']);

        $empresa = $this->get(route('reportes.index', ['rango' => 'mes']))->viewData('reporte');
        $this->assertSame(1_400_000, $empresa['ventas']['valor']);
        $this->assertSame(
            ['Mina Cantera Lajitas' => 1_000_000, 'Mina La Vaca' => 400_000],
            $empresa['frentes']->mapWithKeys(fn (array $f): array => [$f['frente']->nombre => $f['valor']])->all(),
        );
    }

    public function test_report_exports_are_named_after_the_work_front(): void
    {
        $laVaca = $this->frente('Mina La Vaca');
        $this->travelTo('2026-11-20 10:00:00');
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('reportes.excel', ['rango' => 'mes', 'frente' => $laVaca->id]))
            ->assertDownload('reporte-ventas-mina-la-vaca-20261101-20261120.xlsx');
        $this->get(route('reportes.pdf', ['rango' => 'mes', 'frente' => $laVaca->id]))
            ->assertDownload('reporte-ventas-mina-la-vaca-20261101-20261120.pdf');
    }

    public function test_each_work_front_numbers_its_remisiones_independently(): void
    {
        $lajitas = $this->frente('Mina Cantera Lajitas');
        $laVaca = $this->frente('Mina La Vaca');
        $servicio = app(RemisionService::class);
        $vendedor = User::factory()->create();

        $primeraLajitas = $servicio->emitir($vendedor, $this->datos(['frente_id' => $lajitas->id]));
        $segundaLajitas = $servicio->emitir($vendedor, $this->datos(['frente_id' => $lajitas->id]));
        $primeraLaVaca = $servicio->emitir($vendedor, $this->datos(['frente_id' => $laVaca->id]));

        $this->assertSame('000001', $primeraLajitas->numeroFormateado());
        $this->assertSame('000002', $segundaLajitas->numeroFormateado());
        $this->assertSame('000001', $primeraLaVaca->numeroFormateado());
        $this->assertSame('000001 · La Vaca', $primeraLaVaca->referencia());
    }

    public function test_same_number_cannot_repeat_within_a_work_front(): void
    {
        $laVaca = $this->frente('Mina La Vaca');
        Remision::factory()->for($laVaca)->create(['numero' => 7]);
        Remision::factory()->for($this->frente('Mina Cantera Lajitas'))->create(['numero' => 7]);

        $this->expectException(UniqueConstraintViolationException::class);
        Remision::factory()->for($laVaca)->create(['numero' => 7]);
    }

    public function test_lists_show_which_work_front_each_remision_belongs_to(): void
    {
        $remision = Remision::factory()->for($this->frente('Mina La Vaca'))->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('remisiones.index'))->assertSeeInOrder([$remision->numeroFormateado(), 'La Vaca']);
        $this->get(route('dashboard'))->assertSeeInOrder([$remision->numeroFormateado(), 'La Vaca']);
        $this->get(route('remisiones.show', $remision))->assertSee('Mina La Vaca');
    }

    public function test_update_replaces_header_data_saved_at_install(): void
    {
        foreach (['empresa_nombre' => 'CANTERA LAJITAS S.A.S.', 'remision_version' => '03', 'remision_legal' => 'Contrato viejo'] as $clave => $valor) {
            Configuracion::guardar($clave, $valor);
        }

        (require database_path('migrations/2026_12_02_144701_actualizar_datos_de_remision_en_configuracion.php'))->up();

        $this->assertSame('CANTERA LAJITAS SAS', Configuracion::valor('empresa_nombre'));
        $this->assertSame('04', Configuracion::valor('remision_version'));
        $this->assertSame('05-ENE-2027', Configuracion::valor('remision_aprobado'));
        $this->assertNull(Configuracion::valor('remision_legal'));
    }

    public function test_remision_history_filters_by_work_front(): void
    {
        $laVaca = $this->frente('Mina La Vaca');
        $deLaVaca = Remision::factory()->for($laVaca)->create();
        Remision::factory()->for($this->frente('Mina Cantera Lajitas'))->create();

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('remisiones.index', ['frente' => $laVaca->id]));

        $this->assertSame([$deLaVaca->id], $response->viewData('remisiones')->pluck('id')->all());
    }
}

<?php

namespace Tests\Feature;

use App\Enums\EstadoRemision;
use App\Enums\FormaPago;
use App\Models\Configuracion;
use App\Models\Remision;
use App\Models\User;
use App\Support\TopeDonaciones;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DonacionControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const TOPE = 10_000_000;

    public function test_admin_sets_monthly_cap_written_with_dots(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('donaciones.tope'), ['tope' => '10.000.000'])
            ->assertRedirect(route('donaciones.index'));

        $this->assertSame(self::TOPE, TopeDonaciones::delMes()->tope);
        $this->assertDatabaseHas('auditoria', ['accion' => 'donaciones.tope', 'user_id' => $admin->id]);
    }

    public function test_empty_value_removes_the_cap(): void
    {
        Configuracion::guardar(TopeDonaciones::CLAVE, (string) self::TOPE);

        $this->actingAs(User::factory()->admin()->create())->put(route('donaciones.tope'), ['tope' => '']);

        $this->assertFalse(TopeDonaciones::delMes()->tieneTope());
    }

    public function test_rejects_cap_that_is_not_a_number(): void
    {
        $this->actingAs(User::factory()->admin()->create())->put(route('donaciones.tope'), ['tope' => 'diez millones'])
            ->assertSessionHasErrors('tope', errorBag: 'tope');

        $this->assertFalse(TopeDonaciones::delMes()->tieneTope());
    }

    public function test_seller_cannot_change_the_cap(): void
    {
        $this->actingAs(User::factory()->create())->put(route('donaciones.tope'), ['tope' => '1'])->assertForbidden();

        $this->assertFalse(TopeDonaciones::delMes()->tieneTope());
    }

    public function test_page_counts_only_this_months_issued_donations_and_warns_when_cap_is_exceeded(): void
    {
        Configuracion::guardar(TopeDonaciones::CLAVE, (string) self::TOPE);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 6_000_000]);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 5_000_000]);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 9_000_000, 'estado' => EstadoRemision::Anulada]);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 20_000_000, 'emitida_en' => now()->subMonthNoOverflow()]);
        Remision::factory()->create(['forma_pago' => FormaPago::Efectivo, 'total' => 30_000_000]);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('donaciones.index'));

        $response->assertOk();
        $this->assertSame(11_000_000, $response->viewData('resumen')->donado);
        $this->assertCount(2, $response->viewData('remisiones'));
        $response->assertSee('Se superó el tope de donaciones');
        $response->assertSee('$ 1.000.000');
    }

    public function test_no_warning_while_donations_stay_under_the_cap(): void
    {
        Configuracion::guardar(TopeDonaciones::CLAVE, (string) self::TOPE);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => self::TOPE]);

        $this->actingAs(User::factory()->admin()->create())->get(route('donaciones.index'))
            ->assertDontSee('Se superó el tope de donaciones');
    }

    public function test_previous_month_can_be_reviewed(): void
    {
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 4_000_000, 'emitida_en' => now()->subMonthNoOverflow()]);

        $response = $this->actingAs(User::factory()->admin()->create())
            ->get(route('donaciones.index', ['mes' => now()->subMonthNoOverflow()->format('Y-m')]));

        $this->assertSame(4_000_000, $response->viewData('resumen')->donado);
    }

    public function test_new_remision_form_receives_the_cap_status(): void
    {
        Configuracion::guardar(TopeDonaciones::CLAVE, (string) self::TOPE);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 12_000_000]);

        $response = $this->actingAs(User::factory()->create())->get(route('remisiones.create'));

        $this->assertTrue($response->viewData('donaciones')->superado());
        $response->assertSee('avísale al administrador');
    }

    public function test_admin_dashboard_warns_when_cap_is_exceeded(): void
    {
        Configuracion::guardar(TopeDonaciones::CLAVE, (string) self::TOPE);
        Remision::factory()->create(['forma_pago' => FormaPago::Donacion, 'total' => 12_000_000]);

        $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))
            ->assertSee('Se superó el tope de donaciones');
    }
}

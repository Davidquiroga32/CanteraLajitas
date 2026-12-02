<?php

namespace Tests\Feature;

use App\Enums\TipoDocumento;
use App\Models\Comprador;
use App\Models\MovimientoCartera;
use App\Models\Remision;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CompradorControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_search_filters_by_name_document_or_city(): void
    {
        Comprador::factory()->create(['nombre' => 'Ferretería El Maestro', 'ciudad' => 'Villavicencio']);
        Comprador::factory()->create(['nombre' => 'Marta Bautista', 'ciudad' => 'Cumaral']);

        $response = $this->actingAs(User::factory()->create())->get(route('compradores.index', ['q' => 'cumaral']));

        $response->assertOk();
        $response->assertSee('Marta Bautista');
        $response->assertDontSee('Ferretería El Maestro');
    }

    public function test_seller_creates_buyer_and_panel_opens(): void
    {
        $vendedor = User::factory()->create();

        $response = $this->actingAs($vendedor)->post(route('compradores.store'), [
            'nombre' => '  Obras   del Llano  ',
            'tipo_documento' => 'NIT',
            'documento' => '901.555.000-1',
            'ciudad' => 'Acacías',
            'impuestos' => 'no',
        ]);

        $comprador = Comprador::query()->firstOrFail();
        $response->assertRedirect(route('compradores.index', ['ver' => $comprador->id]));
        $this->assertSame('Obras del Llano', $comprador->nombre);
        $this->assertSame(TipoDocumento::NIT, $comprador->tipo_documento);
    }

    public function test_rejects_duplicate_document(): void
    {
        Comprador::factory()->create(['documento' => '17.345.220']);

        $response = $this->actingAs(User::factory()->create())->post(route('compradores.store'), [
            'nombre' => 'Otro',
            'tipo_documento' => 'CC',
            'documento' => '17.345.220',
            'ciudad' => 'Restrepo',
        ]);

        $response->assertSessionHasErrors(['documento' => 'Ya existe un comprador con ese documento.'], errorBag: 'comprador');
        $this->assertSame(1, Comprador::query()->count());
    }

    public function test_requires_all_fields_and_valid_document(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('compradores.store'), [
            'nombre' => '',
            'tipo_documento' => 'PAS',
            'documento' => 'ABC123',
            'ciudad' => '',
        ]);

        $response->assertSessionHasErrors(['nombre', 'tipo_documento', 'documento', 'ciudad'], errorBag: 'comprador');
    }

    public function test_saves_buyer_taxes(): void
    {
        $this->actingAs(User::factory()->create())->post(route('compradores.store'), [
            'nombre' => 'Constructora Guaviare',
            'tipo_documento' => 'NIT',
            'documento' => '901.000.111-2',
            'ciudad' => 'San José del Guaviare',
            'impuestos' => 'si',
            'retefuente' => '1',
            'reteica' => '1',
        ]);

        $comprador = Comprador::query()->sole();
        $this->assertTrue($comprador->retefuente);
        $this->assertTrue($comprador->reteica);
    }

    public function test_requires_choosing_a_tax_when_buyer_pays_taxes(): void
    {
        $response = $this->actingAs(User::factory()->create())->post(route('compradores.store'), [
            'nombre' => 'Constructora Guaviare',
            'tipo_documento' => 'NIT',
            'documento' => '901.000.111-2',
            'ciudad' => 'San José del Guaviare',
            'impuestos' => 'si',
        ]);

        $response->assertSessionHasErrors('impuestos', errorBag: 'comprador');
        $this->assertSame(0, Comprador::query()->count());
    }

    public function test_answering_no_taxes_clears_checked_taxes(): void
    {
        $comprador = Comprador::factory()->create(['retefuente' => true]);

        $this->actingAs(User::factory()->admin()->create())->patch(route('compradores.update', $comprador), [
            'nombre' => $comprador->nombre,
            'tipo_documento' => 'NIT',
            'documento' => $comprador->documento,
            'ciudad' => 'Calamar',
            'impuestos' => 'no',
            'retefuente' => '1',
        ]);

        $this->assertFalse($comprador->fresh()->retefuente);
    }

    public function test_only_admin_can_edit_buyer(): void
    {
        $comprador = Comprador::factory()->create(['nombre' => 'Original']);
        $datos = ['nombre' => 'Cambiado', 'tipo_documento' => 'CC', 'documento' => $comprador->documento, 'ciudad' => 'Granada', 'impuestos' => 'no'];

        $this->actingAs(User::factory()->create())->patch(route('compradores.update', $comprador), $datos)->assertForbidden();
        $this->assertSame('Original', $comprador->fresh()->nombre);

        $this->actingAs(User::factory()->admin()->create())->patch(route('compradores.update', $comprador), $datos)
            ->assertRedirect(route('compradores.index', ['ver' => $comprador->id]));
        $this->assertSame('Cambiado', $comprador->fresh()->nombre);
        $this->assertDatabaseHas('auditoria', ['accion' => 'comprador.editado', 'auditable_id' => $comprador->id]);
    }

    public function test_panel_shows_balances_and_only_the_sellers_own_history(): void
    {
        $vendedor = User::factory()->create();
        $comprador = Comprador::factory()->create();
        MovimientoCartera::factory()->for($comprador)->deuda(450_000)->create();
        $propia = Remision::factory()->for($comprador)->for($vendedor, 'vendedor')->create(['numero' => 41]);
        $ajena = Remision::factory()->for($comprador)->create(['numero' => 42]);

        $response = $this->actingAs($vendedor)->get(route('compradores.index', ['ver' => $comprador->id]));

        $response->assertOk();
        $response->assertSee('$ 450.000');
        $response->assertSee($propia->numeroFormateado());
        $response->assertDontSee($ajena->numeroFormateado());
    }

    public function test_admin_sees_delete_confirmation_in_buyer_panel(): void
    {
        $comprador = Comprador::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->get(route('compradores.index', ['ver' => $comprador->id]))
            ->assertSee('Eliminar comprador')
            ->assertSee('¿Seguro que quieres eliminar a '.$comprador->nombre.'?', false)
            ->assertSeeInOrder(['No, cancelar', 'Sí, eliminar']);
    }

    public function test_buyer_created_by_mistake_without_history_is_removed_completely(): void
    {
        $comprador = Comprador::factory()->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('compradores.destroy', $comprador))
            ->assertRedirect(route('compradores.index'));

        $this->assertNull(Comprador::withTrashed()->find($comprador->id));
        $this->assertDatabaseHas('auditoria', ['accion' => 'comprador.eliminado']);
    }

    public function test_deleting_a_buyer_with_history_keeps_their_remisiones(): void
    {
        $comprador = Comprador::factory()->create(['nombre' => 'Ferretería El Maestro']);
        $remision = Remision::factory()->for($comprador)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->delete(route('compradores.destroy', $comprador));

        $this->assertSoftDeleted($comprador);
        $this->assertSame([], $this->get(route('compradores.index'))->viewData('compradores')->modelKeys());
        $this->get(route('remisiones.show', $remision))->assertSee('Ferretería El Maestro');
    }

    public function test_buyer_who_owes_money_cannot_be_deleted(): void
    {
        $comprador = Comprador::factory()->create();
        MovimientoCartera::factory()->for($comprador)->deuda(450_000)->create();

        $this->actingAs(User::factory()->admin()->create())->delete(route('compradores.destroy', $comprador))
            ->assertSessionHasErrors('eliminar', errorBag: 'eliminar');

        $this->assertNotSoftDeleted($comprador);
    }

    public function test_seller_cannot_delete_buyers(): void
    {
        $comprador = Comprador::factory()->create();

        $this->actingAs(User::factory()->create())->delete(route('compradores.destroy', $comprador))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('compradores.index', ['ver' => $comprador->id]))->assertDontSee('Eliminar comprador');

        $this->assertNotSoftDeleted($comprador);
    }

    public function test_restored_buyer_returns_to_the_list(): void
    {
        $comprador = Comprador::factory()->create();
        Remision::factory()->for($comprador)->create();
        $comprador->delete();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('compradores.index', ['eliminados' => 1]))->assertSee($comprador->nombre)->assertSee('Restaurar');
        $this->post(route('compradores.restaurar', $comprador))->assertRedirect(route('compradores.index', ['ver' => $comprador->id]));

        $this->assertNotSoftDeleted($comprador);
    }

    public function test_creating_a_buyer_with_the_document_of_a_deleted_one_suggests_restoring(): void
    {
        $eliminado = Comprador::factory()->create(['nombre' => 'Marta Bautista', 'documento' => '40.123.456']);
        $eliminado->delete();

        $response = $this->actingAs(User::factory()->create())->post(route('compradores.store'), [
            'nombre' => 'Marta B.',
            'tipo_documento' => TipoDocumento::CC->value,
            'documento' => '40.123.456',
            'ciudad' => 'Cumaral',
            'impuestos' => 'no',
        ]);

        $response->assertSessionHasErrorsIn('comprador', ['documento' => 'Ese documento es de Marta Bautista, que fue eliminado. Restáuralo desde "Compradores eliminados" en vez de crearlo de nuevo.']);
    }
}

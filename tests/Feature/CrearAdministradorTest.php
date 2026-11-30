<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class CrearAdministradorTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_an_active_admin_with_normalized_id_and_email(): void
    {
        $this->artisan('cantera:administrador', ['nombre' => 'Ana Prueba', 'cedula' => '1120000001', 'correo' => 'Ana@Cantera.test'])
            ->expectsOutputToContain('Administrador creado: Ana Prueba')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'ana@cantera.test')->sole();
        $this->assertTrue($admin->isAdmin());
        $this->assertSame('1.120.000.001', $admin->cedula);
    }

    public function test_refuses_an_email_or_id_that_already_exists(): void
    {
        User::factory()->create(['email' => 'ana@cantera.test']);

        $this->artisan('cantera:administrador', ['nombre' => 'Ana Prueba', 'cedula' => '1120000001', 'correo' => 'ana@cantera.test'])
            ->assertFailed();

        $this->assertSame(1, User::query()->count());
    }
}

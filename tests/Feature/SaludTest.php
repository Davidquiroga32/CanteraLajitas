<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class SaludTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_health_check_is_up_with_database_and_enough_disk(): void
    {
        config(['app.disco_libre_minimo' => 0.0]);

        $this->get('/up')->assertOk();
    }

    public function test_health_check_fails_when_disk_is_almost_full(): void
    {
        config(['app.debug' => false, 'app.disco_libre_minimo' => 1.01]);

        $this->get('/up')->assertInternalServerError()->assertDontSee('espacio en el disco');
    }
}

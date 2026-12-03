<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AppInstalableTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_login_and_app_pages_link_the_manifest(): void
    {
        $this->get(route('login'))->assertSee('rel="manifest"', false);
        $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertSee('rel="manifest"', false);
    }

    public function test_manifest_opens_full_screen_with_existing_icons(): void
    {
        $manifiesto = json_decode((string) file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifiesto['display']);
        $this->assertSame('/', $manifiesto['start_url']);
        $this->assertContains('192x192', array_column($manifiesto['icons'], 'sizes'));
        $this->assertContains('maskable', array_column($manifiesto['icons'], 'purpose'));

        foreach ($manifiesto['icons'] as $icono) {
            $this->assertFileExists(public_path(ltrim($icono['src'], '/')));
            $this->assertSame($icono['sizes'], implode('x', array_slice(getimagesize(public_path(ltrim($icono['src'], '/'))), 0, 2)));
        }
    }

    public function test_pages_are_prefetched_but_never_downloads_print_or_logout(): void
    {
        $html = $this->actingAs(User::factory()->create())->get(route('dashboard'))->getContent();

        $this->assertStringContainsString('<script type="speculationrules">', $html);
        $this->assertStringContainsString('"prefetch"', $html);
        $this->assertStringNotContainsString('"prerender"', $html);
        foreach (['"/logout"', '"/*excel*"', '"/*pdf*"', '"/*imprimir*"'] as $excluida) {
            $this->assertStringContainsString($excluida, $html);
        }
    }

    public function test_offline_page_exists_for_the_service_worker(): void
    {
        $this->assertStringContainsString("'/sin-conexion.html'", (string) file_get_contents(public_path('sw.js')));
        $this->assertFileExists(public_path('sin-conexion.html'));
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class PwaAndAccessibilityTest extends TestCase
{
    use DatabaseTransactions;

    public function test_manifest_and_pwa_assets_are_valid_and_present(): void
    {
        $manifestPath = public_path('manifest.json');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(file_get_contents($manifestPath), true);
        $this->assertIsArray($manifest);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertNotEmpty($manifest['name'] ?? null);
        $this->assertNotEmpty($manifest['short_name'] ?? null);
        $this->assertNotEmpty($manifest['start_url'] ?? null);
        $this->assertNotEmpty($manifest['theme_color'] ?? null);
        $this->assertNotEmpty($manifest['background_color'] ?? null);

        $icons = collect($manifest['icons'] ?? []);
        $this->assertTrue($icons->contains(fn ($i) => ($i['sizes'] ?? '') === '192x192' && ($i['purpose'] ?? '') === 'any'));
        $this->assertTrue($icons->contains(fn ($i) => ($i['sizes'] ?? '') === '512x512' && ($i['purpose'] ?? '') === 'any'));
        $this->assertTrue($icons->contains(fn ($i) => ($i['sizes'] ?? '') === '192x192' && ($i['purpose'] ?? '') === 'maskable'));
        $this->assertTrue($icons->contains(fn ($i) => ($i['sizes'] ?? '') === '512x512' && ($i['purpose'] ?? '') === 'maskable'));

        foreach ($icons as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('admin/js/pwa-accessibility.js'));
    }

    public function test_login_page_includes_pwa_metadata_and_accessible_controls(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('viewport-fit=cover', false);
        $response->assertSee('apple-mobile-web-app-capable', false);
        $response->assertSee('data-pwa-install-btn', false);
        $response->assertSee('id="pwaIosInstallModal"', false);
        $response->assertSee('pwa-accessibility.js', false);
        $response->assertSee('<button type="button" class="input-group-text" id="togglePassword"', false);
    }

    public function test_authenticated_layout_includes_pwa_install_and_accessibility_landmarks(): void
    {
        $user = User::whereHas('employee')->first() ?? User::first();
        $this->assertNotNull($user, 'Expected at least one seeded user in database');

        $response = $this->followingRedirects()->actingAs($user)->get(route('dashboard'));

        $response->assertOk();
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('viewport-fit=cover', false);
        $response->assertSee('class="skip-to-content"', false);
        $response->assertSee('id="main-content"', false);
        $response->assertSee('data-pwa-install-btn', false);
        $response->assertSee('aria-label="Toggle navigation sidebar"', false);
        $response->assertSee('id="pwaIosInstallModal"', false);
        $response->assertSee('pwa-accessibility.js', false);
    }
}

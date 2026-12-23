<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_includes_pwa_meta_tags_and_ios_install_hint(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('rel="manifest"', false);
        $response->assertSee('apple-touch-icon', false);
        $response->assertSee('apple-mobile-web-app-capable', false);
        $response->assertSee('serviceWorker', false);
        $response->assertSee('Tambah ke Layar Utama');
    }

    public function test_login_page_includes_pwa_meta_tags(): void
    {
        $response = $this->get(route('login'));

        $response->assertOk();
        $response->assertSee('rel="manifest"', false);
    }

    public function test_manifest_is_valid_and_references_existing_icons(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame('standalone', $manifest['display']);
        $this->assertNotEmpty($manifest['icons']);

        foreach ($manifest['icons'] as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
        }

        $this->assertFileExists(public_path('sw.js'));
        $this->assertFileExists(public_path('offline.html'));
        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
    }
}

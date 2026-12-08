<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Panel admin tidak memuat apa pun dari pihak ketiga (font, avatar) dan memakai tampilan merek situs. */
class AdminAssetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_panel_admin_tanpa_aset_pihak_ketiga_dan_bermerek_situs(): void
    {
        config(['simulator.mfa_required' => false]);
        $admin = tap(User::factory()->create(['name' => 'Ani Admin']), fn ($u) => $u->forceFill(['role' => 'admin'])->save());
        $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

        foreach (['fonts.bunny.net', 'fonts.googleapis.com', 'ui-avatars.com'] as $host) {
            $this->assertStringNotContainsString($host, $html, "panel admin memuat $host");
        }
        $this->assertStringContainsString('/css/admin.css?v=', $html);
        $this->assertStringContainsString('class="uo-brand"', $html);
        $this->assertStringContainsString('data:image/svg+xml;base64,', $html);
        $this->assertStringContainsString('>A</text>', base64_decode(str($html)->after('data:image/svg+xml;base64,')->before('"')->toString()));
    }
}

<?php

namespace Tests\Feature;

use App\Http\Controllers\SimulatorController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SimulatorAssetTest extends TestCase
{
    use RefreshDatabase;

    public function test_skrip_utama_disajikan_terpisah_berversi_dan_disimpan_selamanya(): void
    {
        $p = SimulatorController::simulatorParts();
        $html = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();
        // HTML beranda kecil: skrip utama diganti tautan defer di <head>, data akun tetap tersisip
        $this->assertStringContainsString('<script defer src="/aset/simulator-'.$p['hash']['js'].'.js"></script>', $html);
        $this->assertStringContainsString('<link rel="stylesheet" href="/aset/simulator-'.$p['hash']['css'].'.css">', $html);
        $this->assertStringNotContainsString('.qcard{', $html);
        $this->assertStringNotContainsString('function vExam', $html);
        $this->assertStringContainsString('window.UO_API={', $html);
        $this->assertLessThan(strpos($html, '</head>'), strpos($html, 'window.UO_API={'));
        $this->assertLessThan(12 * 1024, strlen($html));

        $r = $this->get('/aset/simulator-'.$p['hash']['js'].'.js')->assertOk()
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->assertStringContainsString('function vExam', $r->getContent());
        $this->assertStringStartsWith('application/javascript', $r->headers->get('Content-Type'));
        $this->assertEmpty($r->headers->getCookies(), 'tanpa cookie sesi agar boleh disimpan');

        $css = $this->get('/aset/simulator-'.$p['hash']['css'].'.css')->assertOk()->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->assertStringContainsString('.qcard', $css->getContent());
        $this->assertStringStartsWith('text/css', $css->headers->get('Content-Type'));
        $this->get('/aset/simulator-000000000000.js')->assertNotFound();
        $this->get('/aset/simulator-'.$p['hash']['js'].'.css')->assertNotFound();
    }
}

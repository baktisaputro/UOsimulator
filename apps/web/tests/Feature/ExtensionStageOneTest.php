<?php

namespace Tests\Feature;

use App\Models\ExtensionRelease;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD §4.7 tahap 1: versi.json publik untuk cek pembaruan, panduan beranchor, kebijakan privasi, manifest tanpa izin baru. */
class ExtensionStageOneTest extends TestCase
{
    use RefreshDatabase;

    private function release(string $v, string $status): ExtensionRelease
    {
        return ExtensionRelease::create(['version' => $v, 'file_path' => "x/$v.zip", 'sha256' => str_repeat('a', 64), 'size' => 1, 'status' => $status, 'released_at' => now()]);
    }

    public function test_versi_json_publik_tanpa_data_pengguna_dan_cors_hanya_di_jalur_itu(): void
    {
        $this->release('0.2.0', 'available');
        $this->release('0.2.1', 'revoked');
        $this->release('0.3.0', 'latest');
        $r = $this->getJson('/ekstensi/versi.json')->assertOk()->assertHeader('Access-Control-Allow-Origin', '*');
        $this->assertSame(['latest' => '0.3.0', 'revoked' => ['0.2.1'], 'download' => url('/kontribusi/ekstensi')], $r->json());
        $this->assertStringContainsString('public', $r->headers->get('Cache-Control'));
        // boleh di-cache publik, jadi tidak boleh membuat sesi atau memasang cookie
        $this->assertSame([], $r->headers->getCookies());
        $this->assertNull($r->headers->get('Set-Cookie'));
        $this->assertNull($this->get('/syarat')->headers->get('Access-Control-Allow-Origin'));
        $this->assertNull($this->get('/')->headers->get('Access-Control-Allow-Origin'));
        // pengguna login pun mendapat isi yang sama (tanpa identitas)
        $this->actingAs(User::factory()->create())->getJson('/ekstensi/versi.json')->assertExactJson($r->json());
    }

    public function test_panduan_punya_mulai_cepat_dan_pemecahan_masalah_beranchor(): void
    {
        $html = (string) \App\Support\Contributor::guide();
        $this->assertStringContainsString('<h2 id="mulai-cepat">', $html);
        $this->assertStringContainsString('<h2 id="pemecahan-masalah">', $html);
        $this->assertStringContainsString('href="#pemecahan-masalah"', $html);
        $this->assertStringContainsString('Sebelum mengunggah soal', $html);
    }

    public function test_halaman_kebijakan_privasi_ekstensi_publik(): void
    {
        $this->get('/privasi-ekstensi')->assertOk()->assertSee('Tujuan tunggal')->assertSee('tidak pernah dikirim', false);
    }

    public function test_izin_manifest_tetap_sempit_dan_paket_bebas_pola_kredensial(): void
    {
        $dir = base_path('../ut-modul-loader');
        if (! is_dir($dir)) {
            $dir = '/ut-modul-loader';
        }
        if (! is_file("$dir/manifest.json")) {
            $this->markTestSkipped('sumber ekstensi tidak terpasang di lingkungan ini');
        }
        $m = json_decode(file_get_contents("$dir/manifest.json"), true);
        $this->assertSame(['storage', 'unlimitedStorage', 'webNavigation'], $m['permissions']);
        // 0.4.0: host UO Simulator hanya untuk kirim soal & menerima kode sambungan di satu halaman.
        $this->assertSame(['https://univterbuka.kotobee.com/*', 'https://uo.glogor.com/*'], $m['host_permissions']);
        $uoScripts = array_values(array_filter($m['content_scripts'], fn ($c) => str_contains(implode(' ', $c['matches']), 'uo.glogor.com')));
        $this->assertSame([['https://uo.glogor.com/kontribusi/sambungkan*']], array_map(fn ($c) => $c['matches'], $uoScripts));
        $this->assertSame(['sambung.js'], $uoScripts[0]['js']);
        foreach (glob("$dir/*.{js,html,json}", GLOB_BRACE) as $f) {
            foreach (\App\Support\Contributor::SECRET_PATTERNS as $p) {
                $this->assertDoesNotMatchRegularExpression($p, file_get_contents($f), basename($f));
            }
        }
        $js = file_get_contents("$dir/popup.js");
        $this->assertStringContainsString('role=tab', file_get_contents("$dir/popup.html").' '.$js);
        $this->assertStringContainsString('credentials: "omit"', $js, 'cek versi tanpa cookie');
        $this->assertSame(2, substr_count($js, 'credentials: "omit"'), 'cek versi & API kirim soal tanpa cookie');
        // Jalur kirim soal tidak menyentuh data modul tersimpan.
        $send = substr($js, strpos($js, 'kirim soal ke akun sendiri'), strpos($js, '/* ---------- bantuan') - strpos($js, 'kirim soal ke akun sendiri'));
        $this->assertStringNotContainsString('utx_book_', str_replace('Data modul tersimpan (utx_book_*) tidak pernah dibaca', '', $send));
        $this->assertStringContainsString('{ code: p.code || chosen, review: $("#kreview").checked, questions: p.questions }', $send);
    }

    public function test_pola_kredensial_tetap_menangkap_nilai_tertanam(): void
    {
        $bad = ['headers: { Authorization: "Bearer abcdefghijklmnop1234" }', "authorization='Token 0123456789abcdef0123'", 'const t = "uoe_'.str_repeat('a', 48).'";', 'document.cookie'];
        foreach ($bad as $text) {
            $hit = array_filter(\App\Support\Contributor::SECRET_PATTERNS, fn ($p) => preg_match($p, $text));
            $this->assertNotEmpty($hit, $text);
        }
        $ok = 'headers: { Authorization: "Bearer " + l.token }';
        $this->assertEmpty(array_filter(\App\Support\Contributor::SECRET_PATTERNS, fn ($p) => preg_match($p, $ok)));
    }
}

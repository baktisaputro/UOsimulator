<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Contributor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Audit antislop 001 (anti-slop/audit-001-2026-12-09.md): penjaga agar temuan yang sudah diperbaiki tidak kembali. */
class AuditUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_galat_berbahasa_indonesia_dengan_jalan_kembali(): void
    {
        $html = $this->get('/halaman-yang-tidak-ada')->assertNotFound()->getContent();
        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('Halaman ini tidak ditemukan', $html);
        $this->assertStringContainsString('href="/">Ke beranda</a>', $html);
        $this->assertStringNotContainsString('Not Found', $html);
        foreach ([403 => 'tidak punya akses', 419 => 'terlalu lama terbuka', 429 => 'Terlalu banyak percobaan', 500 => 'kesalahan di server'] as $code => $text) {
            $view = view("errors.$code")->render();
            $this->assertStringContainsString($text, $view, (string) $code);
            $this->assertStringContainsString('<main', $view, (string) $code);
        }
    }

    public function test_daftar_periksa_markdown_tanpa_kotak_centang_dan_blok_kode_terjangkau(): void
    {
        $html = (string) Contributor::render(config('kontributor.guide_file'));
        $this->assertStringNotContainsString('type="checkbox"', $html);
        $this->assertStringContainsString('<li class="task">', $html);
        $this->assertStringNotContainsString('<pre>', $html);
        $this->assertStringContainsString('<pre tabindex="0">', $html);
        $this->assertStringNotContainsString('<h1>', (string) Contributor::guide());
    }

    public function test_satu_h1_dan_pemberitahuan_netral_di_kontribusi(): void
    {
        $u = User::factory()->create();
        \App\Models\Announcement::create(['title' => 'Jadwal pemeliharaan', 'body' => 'Malam ini.', 'segment' => ['type' => 'all'], 'priority' => 'penting']);
        $html = $this->actingAs($u)->get('/kontribusi')->assertOk()->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertStringContainsString('Jadwal pemeliharaan', $html);
        $this->assertStringContainsString('class="info notice-row"', $html);
        $this->assertStringNotContainsString('class="ok notice-row"', $html);
    }
}

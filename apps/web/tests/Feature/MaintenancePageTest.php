<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Insiden 9 Des 2026: deploy tanpa --render membuat pengunjung mendapat HTTP 500 selama vendor/ disalin. */
class MaintenancePageTest extends TestCase
{
    public function test_deploy_menyalakan_pemeliharaan_dengan_halaman_yang_sudah_dirender(): void
    {
        $sh = file_get_contents(base_path('deploy/remote-run.sh'));
        $this->assertMatchesRegularExpression('/art down [^\n]*--render=errors::503/', $sh);
    }

    public function test_halaman_503_mandiri_dan_berbahasa_indonesia(): void
    {
        $html = view('errors.503')->render();
        $this->assertStringContainsString('UO Simulator sedang diperbarui', $html);
        $this->assertStringContainsString('lang="id"', $html);
        // Disajikan tanpa framework: tidak boleh bergantung pada aset build, skrip, atau berkas eksternal.
        foreach (['<script', '<link', '/build/', 'http://', 'https://'] as $x) {
            $this->assertStringNotContainsString($x, $html);
        }
    }
}

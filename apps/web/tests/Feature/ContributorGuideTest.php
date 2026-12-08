<?php

namespace Tests\Feature;

use App\Support\Contributor;
use Tests\TestCase;

class ContributorGuideTest extends TestCase
{
    public function test_daftar_isi_tanpa_nomor_ganda(): void
    {
        $html = (string) Contributor::guide();
        $this->assertMatchesRegularExpression('#<nav class="toc"[^>]*><b>Daftar isi</b><ul>#', $html);
        $this->assertStringContainsString('>1. Prasyarat</a>', $html);
    }

    public function test_contoh_checksum_tidak_terpaku_pada_versi_lama(): void
    {
        $this->assertStringContainsString('ut-modul-loader-VERSI.zip', (string) Contributor::guide());
        $this->assertDoesNotMatchRegularExpression('/ut-modul-loader-\d+\.\d+\.\d+\.zip/', (string) Contributor::guide());
    }
}

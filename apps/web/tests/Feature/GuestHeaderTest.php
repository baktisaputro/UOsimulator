<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Header tamu sama di beranda tamu dan halaman situs: tautan Masuk + tombol Daftar ("gratis" disembunyikan di HP). */
class GuestHeaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_header_tamu_sama_di_beranda_dan_halaman_situs(): void
    {
        $pick = function (string $html): array {
            preg_match_all('#<a class="(lk|cta)"[^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', $html, $m, PREG_SET_ORDER);

            return array_map(fn ($x) => [$x[1], parse_url($x[2], PHP_URL_PATH), strip_tags($x[3])], $m);
        };
        $home = $pick($this->get('/')->assertOk()->getContent());
        foreach (['/masuk', '/daftar', '/syarat'] as $page) {
            $this->assertSame(array_slice($home, 0, 2), array_slice($pick($this->get($page)->assertOk()->getContent()), 0, 2), $page);
        }
        $this->assertSame([['lk', '/masuk', 'Masuk'], ['cta', '/daftar', 'Daftargratis']], array_slice($home, 0, 2));
    }
}

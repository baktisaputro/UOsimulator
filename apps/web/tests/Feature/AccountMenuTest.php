<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Menu akun (avatar) harus berisi dan berurutan sama di halaman situs dan di simulator. */
class AccountMenuTest extends TestCase
{
    use RefreshDatabase;

    private function siteMenu(string $html): array
    {
        $dd = substr($html, strpos($html, '<div class="dd">'));
        $dd = substr($dd, 0, strpos($dd, '<hr>'));
        preg_match_all('#<a[^>]*>([^<]+)</a>#', $dd, $m);

        return $m[1];
    }

    private function simulatorMenu(string $html): array
    {
        preg_match('#window\.UO_API=(\{.*?\});?</script>#s', $html, $m);

        return array_column(json_decode($m[1], true)['menu'], 'label');
    }

    public function test_urutan_menu_akun_sama_di_situs_dan_simulator(): void
    {
        foreach (['mahasiswa', 'admin'] as $role) {
            $u = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => $role])->save());
            $sim = $this->simulatorMenu($this->actingAs($u)->get('/')->assertOk()->getContent());
            foreach (['/pengaturan/kata-sandi', '/profil', '/kontribusi', '/undang'] as $page) {
                $this->assertSame($sim, $this->siteMenu($this->actingAs($u)->get($page)->assertOk()->getContent()), "$role $page");
            }
            $this->assertSame(['Beranda simulator', 'Pilih mata kuliah', 'Profil', 'Kontribusi soal', 'Undang teman',
                'Pengaturan pemberitahuan', 'Ganti kata sandi'], array_slice($sim, 0, 7));
            $nav = fn ($html) => preg_match('#<nav class="nv">(.*?)</nav>#s', $html, $m) ? array_map('trim', preg_split('#<[^>]+>#', $m[1], -1, PREG_SPLIT_NO_EMPTY)) : [];
            $this->assertSame(['Mata kuliah', 'Profil', 'Kontribusi'], array_values(array_filter($nav($this->actingAs($u)->get('/profil')->getContent()))));
            $sj = json_decode(preg_match('#window\.UO_API=(\{.*?\});?</script>#s', $this->actingAs($u)->get('/')->getContent(), $mm) ? $mm[1] : '{}', true);
            $this->assertSame(['Mata kuliah', 'Profil', 'Kontribusi'], array_column(array_filter($sj['menu'], fn ($i) => $i['nav']), 'short'));
            $this->assertSame($role === 'admin', in_array('Panel admin', $sim, true));
        }
    }
}

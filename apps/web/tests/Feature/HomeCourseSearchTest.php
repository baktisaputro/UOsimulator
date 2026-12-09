<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Pencarian MK di beranda mahasiswa: katalog ikut dikirim, MK siap bisa ditambahkan langsung. */
class HomeCourseSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        Cache::flush();
    }

    private function cfg(User $u): array
    {
        $html = $this->actingAs($u)->get('/')->assertOk()->getContent();
        preg_match('/window\.UO_API=(\{.*?\})<\/script>/s', $html, $m);
        $this->assertNotEmpty($m, 'UO_API tidak ditemukan');

        return json_decode($m[1], true);
    }

    public function test_beranda_mahasiswa_membawa_katalog_dan_tautan_tambah(): void
    {
        $cfg = $this->cfg(User::factory()->create());
        $this->assertArrayHasKey('catalog', $cfg);
        $this->assertNotEmpty($cfg['catalog']['all'] ?? $cfg['catalog']['idx'] ?? null);
        $this->assertStringEndsWith('/mata-kuliah/tambah', $cfg['links']['addCourse']);
    }

    public function test_tambah_mk_siap_menambah_tanpa_menghapus_yang_lama(): void
    {
        $u = User::factory()->create();
        [$a, $b] = Course::orderBy('code')->take(2)->get()->all();
        $u->courses()->attach($a);
        $this->actingAs($u)->post('/mata-kuliah/tambah', ['code' => strtolower($b->code)])
            ->assertRedirect('/')->assertSessionHas('status', $b->code.' ditambahkan ke mata kuliah Anda.');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $u->courses()->pluck('courses.id')->all());
        // menambah dua kali tidak menggandakan
        $this->actingAs($u)->post('/mata-kuliah/tambah', ['code' => $b->code]);
        $this->assertSame(2, $u->courses()->count());
    }

    public function test_mk_tanpa_bank_soal_diarahkan_ke_daftar_dengan_pencarian_terisi(): void
    {
        $u = User::factory()->create();
        Course::create(['code' => 'XXXX9999', 'name' => 'MK Kosong', 'exam_n' => 10, 'exam_minutes' => 30]);
        Cache::flush();
        $this->actingAs($u)->post('/mata-kuliah/tambah', ['code' => 'XXXX9999'])
            ->assertRedirect('/mata-kuliah?q=XXXX9999')->assertSessionHas('info');
        $this->assertSame(0, $u->courses()->count());
        $this->actingAs($u)->get('/mata-kuliah?q=XXXX9999')->assertOk()->assertSee('value="XXXX9999"', false);
    }

    public function test_tamu_tidak_bisa_menambah(): void
    {
        $this->post('/mata-kuliah/tambah', ['code' => 'EKMA4483'])->assertRedirect();
        $this->assertSame(0, \DB::table('enrolments')->count());
    }
}

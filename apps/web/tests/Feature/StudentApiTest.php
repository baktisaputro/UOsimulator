<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ekma4483', 'fsab4104'] as $f) {
            ImportBanks::importBank(json_decode(file_get_contents(database_path("seeders/banks/$f.json")), true), 'published');
        }
    }

    public function test_tamu_melihat_landing_tanpa_isi_soal(): void
    {
        $html = $this->get('/')->assertOk()->assertSee('window.UO_PUBLIC={', false)->assertDontSee('window.UO_API={', false)->getContent();
        preg_match('/window\.UO_PUBLIC=(\{.*?\})<\/script>/', $html, $m);
        $cfg = json_decode($m[1], true);
        $ekma = Course::where('code', 'EKMA4483')->first();
        // PRD §4.14: <= 12 MK → semua baris ringkas disisipkan langsung, tanpa indeks terpisah.
        $c = collect($cfg['all'])->firstWhere(0, 'EKMA4483');
        $this->assertSame(['EKMA4483', $ekma->name, 1], array_slice($c, 0, 3));
        $this->assertNull($cfg['idx']);
        $this->assertSame(Course::count(), $cfg['total']);
        $q = $ekma->questions()->where('type', 'single')->first();
        $this->assertStringNotContainsString(json_encode($q->body['exp'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), $m[1]);

        $this->getJson('/api/bootstrap')->assertUnauthorized();
        $this->get('/mata-kuliah')->assertRedirect('/masuk');
        $this->actingAs(User::factory()->create())->get('/')->assertOk()->assertSee('window.UO_API={', false)->assertDontSee('window.UO_PUBLIC={', false);
    }

    public function test_daftar_dari_landing_langsung_ikut_mk_pilihan(): void
    {
        $this->get('/daftar?mk=EKMA4483')->assertOk()->assertSee('name="mk" value="EKMA4483"', false);
        $this->get('/daftar?mk=TIDAKADA')->assertOk()->assertDontSee('name="mk"', false);
        $this->post('/daftar', ['name' => 'Baru', 'email' => 'baru@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'mk' => 'EKMA4483', 'accept_tos' => '1'])
            ->assertRedirect('/profil');
        $this->assertSame(['EKMA4483'], User::where('email', 'baru@contoh.id')->first()->courses()->pluck('code')->all());
    }

    public function test_daftar_tidak_bisa_menyetel_peran(): void
    {
        $this->post('/daftar', ['name' => 'X', 'email' => 'x@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin', 'accept_tos' => '1'])
            ->assertRedirect('/profil');
        $this->assertSame('mahasiswa', User::where('email', 'x@contoh.id')->value('role'));
    }

    public function test_bootstrap_hanya_berisi_mk_yang_diikuti_dan_riwayat_milik_sendiri(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $ekma = Course::where('code', 'EKMA4483')->first();
        $a->courses()->attach($ekma);
        $b->courses()->attach($ekma);

        $h = ['id' => 'h1', 'code' => 'EKMA4483', 'mode' => 'ujian', 'score' => 80, 'at' => 1764800000000, 'qids' => ['EB-001']];
        $this->actingAs($a)->postJson('/api/attempts', ['h' => $h])->assertNoContent();
        $this->actingAs($a)->postJson('/api/attempts', ['h' => $h])->assertNoContent(); // idempoten

        $d = $this->actingAs($a)->getJson('/api/bootstrap')->assertOk()->json();
        $this->assertSame(['EKMA4483'], array_column($d['courses'], 'code'));
        $this->assertCount(1, $d['history']);
        $this->assertCount(0, $this->actingAs($b)->getJson('/api/bootstrap')->json('history'));

        $this->actingAs($a)->postJson('/api/attempts', ['h' => ['code' => 'FSAB4104'] + $h])->assertForbidden();
    }

    public function test_sesi_aktif_disimpan_dan_dihapus(): void
    {
        $u = User::factory()->create();
        $u->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $this->withCredentials()->withUnencryptedCookie('uo_dev', str_repeat('a', 24));
        $this->actingAs($u)->putJson('/api/active', ['s' => ['code' => 'EKMA4483', 'pos' => 3]])->assertNoContent();
        $this->assertSame(3, $this->getJson('/api/bootstrap')->json('active.pos'));
        $this->deleteJson('/api/active')->assertNoContent();
        $this->assertNull($this->getJson('/api/bootstrap')->json('active'));
    }

    public function test_perintah_hapus_akun_hanya_untuk_mahasiswa(): void
    {
        $m = User::factory()->create(['email' => 'uji-hapus@contoh.invalid']);
        $m->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $adm = User::factory()->create(['email' => 'adm@contoh.invalid']);
        $adm->forceFill(['role' => 'admin'])->save();

        $this->artisan('uo:hapus-akun', ['email' => ['uji-hapus@contoh.invalid', 'adm@contoh.invalid', 'tidakada@contoh.invalid']])
            ->expectsOutputToContain('dihapus: uji-hapus@contoh.invalid')
            ->expectsOutputToContain('DITOLAK: adm@contoh.invalid')
            ->expectsOutputToContain('tidak ada: tidakada@contoh.invalid')
            ->assertFailed();
        $this->assertNull(User::where('email', 'uji-hapus@contoh.invalid')->first());
        $this->assertNotNull(User::where('email', 'adm@contoh.invalid')->first());
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('enrolments')->where('user_id', $m->id)->count());
    }

    public function test_halaman_membawa_data_awal_tanpa_isi_bank_dan_bank_diambil_per_mk(): void
    {
        $u = User::factory()->create();
        $u->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $html = $this->actingAs($u)->get('/')->assertOk()->getContent();
        preg_match('/window\.UO_API=(\{.*?\})<\/script>/s', $html, $m);
        $boot = json_decode($m[1], true)['boot'];
        $this->assertArrayNotHasKey('banks', $boot);
        $c = $boot['courses'][0];
        $this->assertSame('EKMA4483', $c['code']);
        $this->assertGreaterThan(0, $c['sum']['obj']);
        $this->assertSame(16, strlen($c['v']));
        $this->assertStringNotContainsString('"ans"', $html, 'kunci jawaban tidak ikut di halaman');
        $this->assertStringNotContainsString('"questions"', $html);

        $r = $this->getJson('/api/bank/EKMA4483?v='.$c['v'])->assertOk();
        $this->assertSame($c['sum']['obj'], collect($r->json('questions'))->where('type', '!=', 'essay')->count());
        $this->assertStringContainsString('immutable', $r->headers->get('Cache-Control'));
        $this->assertStringContainsString('private', $r->headers->get('Cache-Control'));
        $this->getJson('/api/bank/EKMA4483', ['If-None-Match' => '"'.$c['v'].'"'])->assertStatus(304);
        $this->assertStringContainsString('no-cache', $this->getJson('/api/bank/EKMA4483?v=lama')->headers->get('Cache-Control'));

        $this->getJson('/api/bank/FSAB4104')->assertForbidden();
        auth()->logout();
        $this->getJson('/api/bank/EKMA4483')->assertUnauthorized();
    }

    public function test_riwayat_di_halaman_ringkas_dan_detail_diambil_terpisah(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $a->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $h = ['id' => 'h9', 'code' => 'EKMA4483', 'mode' => 'ujian', 'score' => 70, 'at' => 1764800000000, 'qids' => ['EB-001'], 'wrongIds' => [],
            'byMod' => ['1' => ['c' => 1, 't' => 1]], 'answers' => ['EB-001' => 2], 'order' => ['EB-001' => [3, 1, 0, 2]], 'essay' => []];
        $this->actingAs($a)->postJson('/api/attempts', ['h' => $h])->assertNoContent();

        $html = $this->get('/')->getContent();
        preg_match('/window\.UO_API=(\{.*?\})<\/script>/s', $html, $m);
        $lite = json_decode($m[1], true)['boot']['history'][0];
        $this->assertTrue($lite['lite']);
        $this->assertSame(['EB-001'], $lite['qids']);
        $this->assertArrayHasKey('byMod', $lite);
        $this->assertArrayNotHasKey('answers', $lite);
        $this->assertArrayNotHasKey('order', $lite);

        $full = $this->getJson('/api/attempts/h9')->assertOk()->json();
        $this->assertSame(['EB-001' => 2], $full['answers']);
        $this->assertArrayNotHasKey('lite', $full);
        $this->assertArrayHasKey('answers', $this->getJson('/api/bootstrap')->json('history.0'), 'endpoint lama tetap lengkap');

        $this->actingAs($b)->getJson('/api/attempts/h9')->assertNotFound();
    }

    public function test_kemudahan_disimpan_tanpa_identitas_dan_tampil_di_dasbor(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->postJson('/api/kemudahan', ['score' => 4, 'code' => 'EKMA4483', 'mode' => 'ujian'])->assertNoContent();
        $this->actingAs($u)->postJson('/api/kemudahan', ['score' => 2])->assertNoContent();
        $this->actingAs($u)->postJson('/api/kemudahan', ['score' => 9])->assertStatus(422);
        \Illuminate\Support\Facades\Auth::logout();
        $this->postJson('/api/kemudahan', ['score' => 3])->assertUnauthorized();

        $this->assertSame(2, \App\Models\EaseRating::count());
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('ease_ratings', 'user_id'));

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);
        \Livewire\Livewire::test(\App\Filament\Widgets\OverviewStats::class)->assertSee('Kemudahan simulasi')->assertSee('3 / 5')->assertSee('dari 2 jawaban');
    }

    public function test_masuk_dibatasi_enam_kali_per_menit_secara_bawaan(): void
    {
        $this->assertSame(6, config('simulator.auth_per_minute'));
        for ($i = 0; $i < 6; $i++) {
            $this->post('/masuk', ['email' => 'tidak@ada.id', 'password' => 'salah'])->assertStatus(302);
        }
        $this->post('/masuk', ['email' => 'tidak@ada.id', 'password' => 'salah'])->assertStatus(429);
    }

    public function test_beranda_tamu_dirender_di_server_tanpa_simulator(): void
    {
        $html = $this->get('/')->assertOk()->assertHeader('Cache-Control', 'no-store, private')->getContent();
        // Isi utama ada di HTML pertama: judul, kolom cari, dan baris MK beserta tautan daftar.
        $this->assertStringContainsString('<h1>Latihan UAS untuk mata kuliah UT Anda</h1>', $html);
        $this->assertStringContainsString('id="q"', $html);
        $this->assertStringContainsString('/daftar?mk=EKMA4483', $html);
        // Halaman ringan: tanpa mesin simulator dan tanpa teks "Memuat bank soal".
        $this->assertStringNotContainsString('Memuat bank soal', $html);
        $this->assertStringNotContainsString('function vExam', $html);
        $this->assertLessThan(40 * 1024, strlen($html));
    }

    public function test_beranda_banyak_mk_memakai_indeks_berversi_tanpa_isi_soal(): void
    {
        foreach (range(1, 12) as $i) {
            Course::create(['code' => 'TST'.(1000 + $i), 'name' => "Mata Kuliah Uji $i"]);
        }
        \Illuminate\Support\Facades\Cache::flush();
        preg_match('/window\.UO_PUBLIC=(\{.*?\})<\/script>/', $this->get('/')->getContent(), $m);
        $cfg = json_decode($m[1], true);
        $this->assertNull($cfg['all']);
        $this->assertLessThanOrEqual(5, count($cfg['recent']));
        $this->assertNotEmpty($cfg['programs']);
        $this->assertStringContainsString('/mk-indeks.json?v=', $cfg['idx']);

        $r = $this->get($cfg['idx'])->assertOk()->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->assertCount(Course::count(), $r->json('c'));
        $q = Course::where('code', 'EKMA4483')->first()->questions()->first();
        $this->assertStringNotContainsString(mb_substr($q->body['q'] ?? $q->body['stmt'], 0, 30), $r->getContent());
        $this->get($cfg['idx'], ['If-None-Match' => $r->headers->get('ETag')])->assertStatus(304);
        $this->assertStringContainsString('must-revalidate', $this->get('/mk-indeks.json?v=lama')->headers->get('Cache-Control'));
    }

    public function test_pencarian_tanpa_hasil_dicatat_agregat_tanpa_identitas(): void
    {
        $this->postJson('/cari-kosong', ['q' => '  Kalkulus   LANJUT!! '])->assertNoContent();
        $this->postJson('/cari-kosong', ['q' => 'kalkulus lanjut'])->assertNoContent();
        $this->postJson('/cari-kosong', ['q' => 'ab'])->assertNoContent();
        $this->postJson('/cari-kosong', ['q' => str_repeat('x', 300)])->assertNoContent();
        $rows = \Illuminate\Support\Facades\DB::table('search_misses')->orderBy('id')->get();
        $this->assertSame(['kalkulus lanjut', str_repeat('x', 40)], $rows->pluck('term')->all());
        $this->assertSame(2, (int) $rows[0]->hits);
        $this->assertSame(['id', 'term', 'hits', 'last_at'], \Illuminate\Support\Facades\Schema::getColumnListing('search_misses'));
    }

    public function test_minta_ditambahkan_dari_beranda_tercatat_setelah_memilih_prodi(): void
    {
        $c = Course::create(['code' => 'BARU1234', 'name' => 'MK Belum Ada Soal']);
        $this->get('/daftar?mk=BARU1234')->assertSee('belum tersedia');
        $this->post('/daftar', ['name' => 'Peminta', 'email' => 'minta@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'accept_tos' => '1', 'mk' => 'BARU1234'])->assertRedirect('/profil');
        $p = \App\Models\Program::first();
        $this->post('/profil', ['program_id' => $p->id, 'semester' => 3])->assertRedirect('/mata-kuliah');
        $this->assertDatabaseHas('course_requests', ['course_id' => $c->id, 'program_id' => $p->id]);
        $this->assertSame(0, \App\Models\CourseRequest::where('course_id', Course::where('code', 'EKMA4483')->value('id'))->count());
    }
}

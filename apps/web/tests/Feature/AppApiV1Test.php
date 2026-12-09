<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\ActiveSession;
use App\Models\AppToken;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** API v1 untuk aplikasi (docs/migrasi-nsh.md Fase 1): token Bearer per perangkat, tanpa sesi/cookie/CSRF. */
class AppApiV1Test extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        ImportBanks::importBank(json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true), 'published');
    }

    private function api(?string $token): static
    {
        $this->flushHeaders();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $token ? $this->withToken($token) : $this;
    }

    private function login(string $email = 'a@contoh.id', string $pw = 'rahasia-uji-123', string $device = 'HP Uji'): string
    {
        return $this->api(null)->postJson('/api/v1/masuk', ['email' => $email, 'password' => $pw, 'device' => $device])->assertOk()->json('token');
    }

    private function user(): User
    {
        $u = User::factory()->create(['email' => 'a@contoh.id', 'password' => 'rahasia-uji-123']);
        $u->courses()->attach(Course::where('code', 'EKMA4483')->first());

        return $u;
    }

    public function test_daftar_masuk_dan_data_simulator_tanpa_cookie(): void
    {
        $r = $this->postJson('/api/v1/daftar', ['name' => 'Baru', 'email' => 'baru@contoh.id', 'password' => 'rahasia-uji-123',
            'password_confirmation' => 'rahasia-uji-123', 'accept_tos' => true, 'mk' => 'EKMA4483', 'device' => 'Android Uji'])->assertCreated();
        $token = $r->json('token');
        $this->assertStringStartsWith('uoa_', $token);
        $this->assertSame('no-store, private', $r->headers->get('Cache-Control'));
        $this->assertEmpty($r->headers->getCookies(), 'API v1 tidak boleh menyetel cookie');
        $row = AppToken::sole();
        $this->assertSame(hash('sha256', $token), $row->token_hash, 'hanya hash yang disimpan');
        $this->assertSame('Android Uji', $row->label);
        $this->assertNotNull(User::where('email', 'baru@contoh.id')->value('terms_accepted_at'));

        $b = $this->api($token)->getJson('/api/v1/bootstrap')->assertOk();
        $this->assertEmpty($b->headers->getCookies());
        $this->assertSame(['EKMA4483'], array_column($b->json('courses'), 'code'));
        $this->api($token)->getJson('/api/v1/bank/EKMA4483')->assertOk()->assertJsonPath('code', 'EKMA4483');
        $this->api($token)->getJson('/api/v1/bank/FSAB4104')->assertForbidden();
        $h = ['id' => 'h1', 'code' => 'EKMA4483', 'mode' => 'ujian', 'score' => 80, 'at' => 1764800000000, 'qids' => ['EB-001']];
        $this->api($token)->postJson('/api/v1/attempts', ['h' => $h])->assertNoContent();
        $this->assertSame(['h1'], array_column($this->api($token)->getJson('/api/v1/bootstrap')->json('history'), 'id'));
        $this->api($token)->putJson('/api/v1/favorit/EKMA4483', ['on' => true])->assertSuccessful();
        $this->api($token)->getJson('/api/v1/pemberitahuan')->assertOk();
        $this->api($token)->getJson('/api/v1/saya')->assertOk()->assertJsonPath('user.email', 'baru@contoh.id')->assertJsonMissingPath('user.password');
    }

    public function test_respons_sama_dengan_api_web(): void
    {
        $u = $this->user();
        $token = $this->login();
        $web = $this->api(null)->actingAs($u)->getJson('/api/bank/EKMA4483')->json();
        $this->assertSame($web, $this->api($token)->getJson('/api/v1/bank/EKMA4483')->json());
    }

    public function test_masuk_gagal_validasi_dan_tanpa_token(): void
    {
        $this->user();
        $this->postJson('/api/v1/masuk', ['email' => 'a@contoh.id', 'password' => 'salah'])->assertStatus(422)->assertJsonPath('error', 'kredensial');
        $this->post('/api/v1/daftar', ['email' => 'bukan-email'])->assertStatus(422)->assertJsonValidationErrors(['name', 'email', 'password', 'accept_tos']);
        $this->post('/api/v1/daftar', ['name' => 'X', 'email' => 'a@contoh.id', 'password' => 'rahasia-uji-123', 'password_confirmation' => 'rahasia-uji-123', 'accept_tos' => true])
            ->assertStatus(422)->assertJsonPath('errors.email.0', 'Email ini sudah terdaftar. Silakan masuk.');
        $this->api(null)->get('/api/v1/bootstrap')->assertUnauthorized()->assertJsonPath('error', 'token');
        $this->api('uoe_'.str_repeat('a', 48))->getJson('/api/v1/bootstrap')->assertUnauthorized();
        $this->api('uoa_salah')->getJson('/api/v1/bootstrap')->assertUnauthorized();
        $this->api(null)->getJson('/api/v1/tidak-ada')->assertNotFound()->assertJsonPath('error', 'tidak_ada');
        // Sesi cookie web tidak berlaku di API v1.
        $this->api(null)->actingAs(User::sole())->getJson('/api/v1/bootstrap')->assertUnauthorized();
    }

    public function test_akun_panel_ber_2fa_ditolak(): void
    {
        $u = $this->user();
        $u->forceFill(['role' => 'penyusun', 'app_authentication_secret' => 'JBSWY3DPEHPK3PXP'])->save();
        $this->postJson('/api/v1/masuk', ['email' => 'a@contoh.id', 'password' => 'rahasia-uji-123'])->assertForbidden()->assertJsonPath('error', 'mfa');
        $this->assertSame(0, AppToken::count());
    }

    public function test_keluar_ganti_sandi_dan_cabut_dari_profil(): void
    {
        $u = $this->user();
        $t1 = $this->login(device: 'HP');
        $this->api($t1)->postJson('/api/v1/keluar')->assertNoContent();
        $this->api($t1)->getJson('/api/v1/saya')->assertUnauthorized();

        $t2 = $this->login(device: 'HP Lama');
        $t3 = $this->login(device: 'Tablet');
        $dev = $this->api($t3)->getJson('/api/v1/perangkat')->assertOk()->json('devices');
        $this->assertEqualsCanonicalizing(['HP Lama', 'Tablet'], array_column($dev, 'label'));
        $this->assertSame('Tablet', collect($dev)->firstWhere('current', true)['label']);

        // Profil > Perangkat (web): tampil dan bisa dikeluarkan.
        $html = $this->api(null)->actingAs($u)->get('/profil')->assertOk()->assertSee('id="perangkat"', false)->assertSee('HP Lama')->getContent();
        $id = AppToken::where('label', 'HP Lama')->value('id');
        $this->assertStringContainsString("/profil/perangkat/$id/keluarkan", $html);
        $this->actingAs($u)->post("/profil/perangkat/$id/keluarkan")->assertRedirect('/profil#perangkat');
        $this->api($t2)->getJson('/api/v1/saya')->assertUnauthorized();
        $this->api($t3)->getJson('/api/v1/saya')->assertOk();

        // Perangkat orang lain tidak bisa dicabut.
        $other = User::factory()->create();
        $this->api(null)->actingAs($other)->post('/profil/perangkat/'.AppToken::where('label', 'Tablet')->value('id').'/keluarkan')->assertNotFound();

        // Ganti kata sandi (lewat jalur apa pun) mematikan semua token (PRD §4.9 E).
        $u->forceFill(['password' => 'sandi-baru-yang-kuat-1'])->save();
        $this->api($t3)->getJson('/api/v1/saya')->assertUnauthorized();
        $this->assertSame(0, AppToken::active()->count());
        $this->api(null)->actingAs(User::factory()->create())->get('/profil')->assertOk()->assertDontSee('id="perangkat"', false);
    }

    public function test_sesi_latihan_per_perangkat_aplikasi(): void
    {
        $this->user();
        $hp = $this->login(device: 'HP');
        $tab = $this->login(device: 'Tablet');
        $s = fn ($sid) => ['s' => ['id' => $sid, 'code' => 'EKMA4483', 'pos' => 1, 'answers' => ['a' => 1], 'qids' => ['a', 'b']]];
        $this->api($hp)->putJson('/api/v1/active', $s('s1'))->assertNoContent();
        $this->api($tab)->putJson('/api/v1/active', $s('s2'))->assertNoContent();
        $this->assertSame(2, ActiveSession::count());
        $b = $this->api($hp)->getJson('/api/v1/bootstrap')->json();
        $this->assertSame('s1', $b['active']['id']);
        $this->assertCount(1, $b['otherSessions']);
        $this->api($hp)->deleteJson('/api/v1/active')->assertNoContent();
        $this->assertSame('s2', $this->api($tab)->getJson('/api/v1/bootstrap')->json('active.id'));
    }

    public function test_mata_kuliah_lewat_api(): void
    {
        $this->user();
        $t = $this->login();
        $c = $this->api($t)->getJson('/api/v1/mata-kuliah')->assertOk()->json();
        $ekma = Course::where('code', 'EKMA4483')->value('id');
        $this->assertSame([$ekma], $c['mine']);
        $this->assertTrue(collect($c['courses'])->firstWhere('code', 'EKMA4483')['ready']);
        $this->api($t)->putJson('/api/v1/mata-kuliah', ['courses' => []])->assertOk()->assertJsonPath('mine', []);
        $this->api($t)->getJson('/api/v1/bank/EKMA4483')->assertForbidden();
        $this->api($t)->putJson('/api/v1/mata-kuliah', ['courses' => [$ekma, 999999]])->assertOk()->assertJsonPath('mine', [$ekma]);
    }

    public function test_batas_token_aktif_per_akun(): void
    {
        $u = $this->user();
        foreach (range(1, AppToken::MAX_ACTIVE + 2) as $i) {
            AppToken::issue($u, "P$i");
        }
        $this->assertSame(AppToken::MAX_ACTIVE, AppToken::active()->count());
        $this->assertSame('P'.(AppToken::MAX_ACTIVE + 2), AppToken::active()->latest('id')->value('label'));
    }

    public function test_batas_laju_per_pengguna_dan_per_endpoint(): void
    {
        config(['simulator.auth_per_minute' => 6]);
        $this->user();
        $t = $this->login();
        // Panggilan bertoken dihitung per pengguna, bukan per IP: tidak menghabiskan kuota masuk/daftar dari IP yang sama.
        foreach (range(1, 12) as $_) {
            $this->api($t)->getJson('/api/v1/saya')->assertOk();
        }
        $this->api(null)->postJson('/api/v1/masuk', ['email' => 'a@contoh.id', 'password' => 'rahasia-uji-123'])->assertOk();
        // Tiap endpoint punya kuota sendiri: banyak simpan sesi (240/menit) tidak memblokir bootstrap (60/menit).
        $s = ['s' => ['id' => 's1', 'code' => 'EKMA4483', 'pos' => 0, 'answers' => [], 'qids' => ['a']]];
        foreach (range(1, 70) as $_) {
            $this->api($t)->putJson('/api/v1/active', $s)->assertNoContent();
        }
        $this->api($t)->getJson('/api/v1/bootstrap')->assertOk();
    }
}

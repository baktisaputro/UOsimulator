<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\ActiveSession;
use App\Models\Course;
use App\Models\QuestionAudit;
use App\Models\User;
use App\Support\AccountSignals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/** PRD §4.9 B, B2, D, E: ajakan, sinyal berbagi akun (hanya pesan), keamanan akun dasar. */
class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $u;

    private Course $ekma;

    protected function setUp(): void
    {
        parent::setUp();
        ImportBanks::importBank(json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true), 'published');
        $this->ekma = Course::where('code', 'EKMA4483')->first();
        $this->u = $this->user();
    }

    private function user(string $role = 'mahasiswa'): User
    {
        $u = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => $role])->save());
        $u->courses()->attach($this->ekma);

        return $u;
    }

    private function dev(User $u, string $d): static
    {
        $this->flushSession();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        return $this->actingAs($u)->withCredentials()->withUnencryptedCookie('uo_dev', str_pad($d, 24, 'x'));
    }

    private function save(User $u, string $d, string $sid)
    {
        return $this->dev($u, $d)->putJson('/api/active', ['s' => ['id' => $sid, 'code' => 'EKMA4483', 'pos' => 0, 'answers' => [], 'qids' => ['a']]]);
    }

    // ---- B2: sinyal ----

    public function test_sinyal_jumlah_perangkat_menandai_dan_mengirim_pesan_ramah_dengan_tautan_undangan(): void
    {
        config(['simulator.sharing.devices_7d' => 3]);
        foreach (['a', 'b'] as $d) {
            $this->dev($this->u, $d)->getJson('/api/bootstrap')->assertOk();
        }
        $this->artisan('uo:evaluasi-berbagi')->assertSuccessful();
        $this->assertSame(0, AccountSignals::flaggedCount());
        $this->dev($this->u, 'c')->get('/')->assertOk();
        $this->artisan('uo:evaluasi-berbagi')->assertSuccessful();
        $this->assertSame(1, AccountSignals::flaggedCount());
        $n = $this->u->notifications()->where('type_code', 'berbagi.pesan')->first();
        $this->assertNotNull($n);
        $this->assertSame('/undang', $n->data['url']);
        $this->assertStringContainsString('tidak masalah', $n->data['body']);
        $this->assertStringNotContainsStringIgnoringCase('melanggar', $n->data['body']);
        // tampil sebagai banner beranda (prioritas penting) dan di pusat notifikasi
        $this->assertSame('Belajar bersama teman?', $this->dev($this->u, 'a')->getJson('/api/bootstrap')->json('notices.0.title'));
        // tidak mengubah apa pun pada akun: tetap bisa menyimpan sesi
        $this->save($this->u, 'a', 's1')->assertNoContent();
        // tidak dikirim ulang sebelum jeda
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(1, $this->u->notifications()->where('type_code', 'berbagi.pesan')->count());
        $this->travel(8)->days();
        foreach (['a', 'b', 'c'] as $d) {
            Cache::flush();
            $this->dev($this->u, $d)->get('/');
        }
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(2, $this->u->notifications()->where('type_code', 'berbagi.pesan')->count());
    }

    public function test_sinyal_latihan_bersamaan_dan_ambil_alih(): void
    {
        config(['simulator.sharing.overlaps_7d' => 2, 'simulator.sharing.takeovers_7d' => 2, 'simulator.sharing.devices_7d' => 99]);
        $this->save($this->u, 'hp', 's1')->assertNoContent();
        $this->save($this->u, 'laptop', 's2')->assertNoContent();   // bersamaan #1
        $this->assertSame(1, AccountSignals::counts($this->u->id)['overlaps_7d']);
        $this->save($this->u, 'laptop', 's2');                       // dalam jendela yang sama tidak dihitung ulang
        $this->assertSame(1, AccountSignals::counts($this->u->id)['overlaps_7d']);
        Cache::flush();
        $this->save($this->u, 'hp', 's1');                            // bersamaan #2 dari perangkat lain
        $this->assertSame(2, AccountSignals::counts($this->u->id)['overlaps_7d']);

        $v = $this->user();
        $this->save($v, 'hp', 's1');
        foreach (range(1, 2) as $i) {
            $row = ActiveSession::where('user_id', $v->id)->where('device_id', 'like', ($i % 2 ? 'hp' : 'laptop').'%')->first();
            $this->dev($v, $i % 2 ? 'laptop' : 'hp')->postJson("/api/active/{$row->id}/ambil")->assertOk();
        }
        $this->assertSame(2, AccountSignals::counts($v->id)['takeovers_7d']);
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(2, AccountSignals::flaggedCount());
    }

    public function test_tanda_dihapus_otomatis_setelah_sinyal_turun_selama_jeda(): void
    {
        config(['simulator.sharing.devices_7d' => 2, 'simulator.sharing.clear_days' => 7]);
        $this->dev($this->u, 'a')->get('/');
        $this->dev($this->u, 'b')->get('/');
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(1, AccountSignals::flaggedCount());
        $this->travel(8)->days();   // aktivitas lama keluar dari jendela 7 hari
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(1, AccountSignals::flaggedCount(), 'baru mulai turun');
        $this->travel(8)->days();
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(0, AccountSignals::flaggedCount());
    }

    public function test_peran_khusus_mendapat_pesan_tegas_dan_admin_diberi_tahu(): void
    {
        config(['simulator.sharing.devices_7d' => 2]);
        $admin = $this->user('admin');
        $k = $this->user('penyusun');
        $this->dev($k, 'a')->get('/');
        $this->dev($k, 'b')->get('/');
        $this->artisan('uo:evaluasi-berbagi');
        $this->assertSame(0, $k->notifications()->where('type_code', 'berbagi.pesan')->count());
        $n = $k->notifications()->where('type_code', 'berbagi.peran_khusus')->first();
        $this->assertStringContainsString('hanya boleh dipakai Anda sendiri', $n->data['body']);
        $this->assertSame(1, $admin->notifications()->where('data->title', 'Akun peran khusus ditandai berbagi')->count());
    }

    public function test_tabel_sinyal_tanpa_ip_user_agent_atau_identitas_perangkat(): void
    {
        foreach (Schema::getColumnListing('account_signals') as $c) {
            $this->assertDoesNotMatchRegularExpression('/ip|agent|device|finger|geo|lokasi/i', $c);
        }
        foreach (Schema::getColumnListing('device_activity') as $c) {
            $this->assertDoesNotMatchRegularExpression('/ip_|agent|finger|geo|lokasi/i', $c);
        }
    }

    // ---- B: ajakan ----

    public function test_ajakan_membawa_tautan_undangan_dan_teks_manfaat_dari_konfigurasi(): void
    {
        $html = $this->dev($this->u, 'a')->get('/')->assertOk()->getContent();
        $code = \App\Models\ReferralCode::where('user_id', $this->u->id)->value('code');
        $this->assertStringContainsString(json_encode(url('/r/'.$code)), str_replace('\/', '/', json_encode($html)) ? json_encode(url('/r/'.$code)) : '');
        $this->assertStringContainsString('/r/'.$code, str_replace('\/', '/', $html));
        $this->assertStringContainsString('Manfaat untuk kalian berdua akan diumumkan', $html);
        config(['simulator.invite.benefit_copy' => 'Teks uji manfaat.']);
        $this->assertStringContainsString('Teks uji manfaat.', $this->dev($this->u, 'a')->get('/')->getContent());
        // statistik agregat, tanpa identitas
        $this->dev($this->u, 'a')->postJson('/api/ajakan', ['p' => 'hasil', 'e' => 'bagikan'])->assertNoContent();
        $this->dev($this->u, 'a')->postJson('/api/ajakan', ['p' => 'hasil', 'e' => 'bagikan'])->assertNoContent();
        $this->dev($this->u, 'a')->postJson('/api/ajakan', ['p' => 'x', 'e' => 'bagikan'])->assertUnprocessable();
        $this->assertSame(2, (int) DB::table('invite_prompt_stats')->where('event', 'bagikan')->value('n'));
        $this->assertSame(['id', 'day', 'placement', 'event', 'n'], Schema::getColumnListing('invite_prompt_stats'));
    }

    // ---- E: keamanan ----

    public function test_ganti_kata_sandi_butuh_yang_lama_mencabut_sesi_lain_dan_tercatat(): void
    {
        $this->u->forceFill(['password' => 'lama-rahasia-1'])->save();
        $this->actingAs($this->u)->post('/pengaturan/kata-sandi', ['current_password' => 'salah', 'password' => 'baru-rahasia-2', 'password_confirmation' => 'baru-rahasia-2'])
            ->assertSessionHasErrors('current_password');
        $oldRemember = $this->u->fresh()->remember_token;
        $this->actingAs($this->u)->post('/pengaturan/kata-sandi', ['current_password' => 'lama-rahasia-1', 'password' => 'baru-rahasia-2', 'password_confirmation' => 'baru-rahasia-2'])
            ->assertSessionHasNoErrors()->assertSessionHas('status');
        $u = $this->u->fresh();
        $this->assertTrue(\Hash::check('baru-rahasia-2', $u->password));
        $this->assertNotSame($oldRemember, $u->remember_token, 'cookie "ingat saya" di perangkat lain tidak berlaku lagi');
        $this->assertTrue(QuestionAudit::where('action', 'keamanan')->where('note', 'like', 'Kata sandi diganti%')->exists());
        $this->assertSame(1, $u->notifications()->where('type_code', 'akun.kata_sandi_diganti')->count());
    }

    public function test_sesi_lain_keluar_setelah_kata_sandi_berubah(): void
    {
        // Sesi "perangkat lain" menyimpan hash kata sandi lama (AuthenticateSession): setelah berubah, ia dikeluarkan.
        $this->actingAs($this->u)->get('/profil')->assertOk();
        $this->u->forceFill(['password' => 'kata-sandi-baru-9'])->save();
        $this->get('/profil')->assertRedirect('/masuk');
    }

    public function test_masuk_tercatat_di_audit_dan_kata_sandi_bocor_ditolak_bila_aktif(): void
    {
        $this->u->forceFill(['password' => 'rahasia-masuk-1'])->save();
        $this->post('/masuk', ['email' => $this->u->email, 'password' => 'rahasia-masuk-1'])->assertRedirect();
        $this->assertTrue(QuestionAudit::where('action', 'keamanan')->where('note', 'Masuk')->where('user_id', $this->u->id)->exists());
        \Auth::logout();

        config(['simulator.pwned_check' => true]);
        $down = false;
        \Illuminate\Support\Facades\Http::fake(['api.pwnedpasswords.com/*' => function () use (&$down) {
            return $down ? \Illuminate\Support\Facades\Http::response('', 500) : \Illuminate\Support\Facades\Http::response(strtoupper(substr(sha1('password123'), 5)).':12345', 200);
        }]);
        $this->post('/daftar', ['name' => 'X', 'email' => 'x@contoh.id', 'password' => 'password123', 'password_confirmation' => 'password123', 'accept_tos' => 1])
            ->assertSessionHasErrors('password');
        $this->assertNull(User::where('email', 'x@contoh.id')->first());
        // layanan tidak terjangkau → tetap diizinkan
        $down = true;
        $this->post('/daftar', ['name' => 'Y', 'email' => 'y@contoh.id', 'password' => 'password123', 'password_confirmation' => 'password123', 'accept_tos' => 1])
            ->assertSessionHasNoErrors();
        $this->assertNotNull(User::where('email', 'y@contoh.id')->first());
    }

    public function test_2fa_wajib_untuk_pengguna_panel_mengikuti_konfigurasi(): void
    {
        // Middleware 2FA Filament dipasang saat rute didaftarkan; di produksi UO_MFA_REQUIRED bawaannya true.
        $panel = \Filament\Facades\Filament::getPanel('admin');
        config(['simulator.mfa_required' => true]);
        $this->assertTrue($panel->isMultiFactorAuthenticationRequired());
        $this->assertTrue($panel->hasMultiFactorAuthentication());
        config(['simulator.mfa_required' => false]);
        $this->assertFalse($panel->isMultiFactorAuthenticationRequired());
        $admin = $this->user('admin');
        $this->assertInstanceOf(\Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication::class, $admin);
        $admin->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->assertSame('JBSWY3DPEHPK3PXP', $admin->fresh()->getAppAuthenticationSecret());
        $this->assertNotSame('JBSWY3DPEHPK3PXP', DB::table('users')->where('id', $admin->id)->value('app_authentication_secret'), 'rahasia 2FA terenkripsi');
        $this->assertTrue(QuestionAudit::where('action', 'keamanan')->where('note', '2FA diaktifkan')->exists());
    }

    public function test_label_akun_aktif_di_dasbor(): void
    {
        $admin = $this->user('admin');
        \Livewire\Livewire::actingAs($admin)->test(\App\Filament\Widgets\OverviewStats::class)
            ->assertSee('Akun aktif')->assertSee('Akun mahasiswa')->assertSee('Akun dipakai bersama')->assertDontSee('Mahasiswa aktif');
    }
}

<?php

namespace Tests\Feature;

use App\Http\Responses\PanelLoginResponse;
use App\Http\Responses\PanelLogoutResponse;
use App\Models\User;
use App\Support\AccountMenu;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

/** Alur masuk/keluar: tujuan per peran, 2FA tidak bisa dilewati lewat /masuk, keluar panel ke /masuk. */
class LoginFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, bool $mfa = false): User
    {
        $u = User::factory()->create(['password' => bcrypt('kata-sandi-uji-1')]);
        $u->forceFill(['role' => $role])->save();
        if ($mfa) {
            $u->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        }

        return $u->fresh();
    }

    private function masuk(User $u)
    {
        return $this->post('/masuk', ['email' => $u->email, 'password' => 'kata-sandi-uji-1']);
    }

    public function test_tujuan_setelah_login_per_peran(): void
    {
        $this->masuk($this->user('mahasiswa'))->assertRedirect('/');
        auth()->logout();
        $this->masuk($this->user('penyusun'))->assertRedirect('/');
        auth()->logout();
        $this->masuk($this->user('admin'))->assertRedirect('/admin');
    }

    public function test_bagian_halaman_ikut_setelah_login(): void
    {
        $u = $this->user('penyusun');
        // Tautan ekstensi /kontribusi/ekstensi#unduh: server hanya melihat jalurnya, #unduh dikirim formulir /masuk.
        $this->get('/kontribusi/ekstensi')->assertRedirect('/masuk');
        $this->get('/masuk')->assertSee('name="fragmen"', false);
        // salah kata sandi: #bagian tetap terbawa ke percobaan berikutnya
        $this->post('/masuk', ['email' => $u->email, 'password' => 'salah', 'fragmen' => 'unduh'])->assertRedirect();
        $this->assertSame('unduh', session()->getOldInput('fragmen'));
        $this->post('/masuk', ['email' => $u->email, 'password' => 'kata-sandi-uji-1', 'fragmen' => 'unduh'])
            ->assertRedirect(url('/kontribusi/ekstensi').'#unduh');
        auth()->logout();
        // nilai aneh diabaikan; tanpa tujuan tersimpan tidak ada #bagian
        $this->get('/profil');
        $this->post('/masuk', ['email' => $u->email, 'password' => 'kata-sandi-uji-1', 'fragmen' => '"><script>'])->assertRedirect(url('/profil'));
        auth()->logout();
        $this->masuk($u)->assertRedirect('/');
        auth()->logout();
        $this->post('/masuk', ['email' => $u->email, 'password' => 'kata-sandi-uji-1', 'fragmen' => 'unduh'])->assertRedirect('/');
    }

    public function test_tujuan_yang_diminta_tetap_dihormati(): void
    {
        $this->withSession(['url.intended' => url('/admin/questions')]);
        $this->masuk($this->user('penyusun'))->assertRedirect(url('/admin/questions'));
        auth()->logout();
        $this->withSession(['url.intended' => url('/admin/questions')]);
        $this->masuk($this->user('mahasiswa'))->assertRedirect('/');
    }

    public function test_akun_panel_ber2fa_tidak_bisa_masuk_lewat_halaman_situs(): void
    {
        foreach (['admin', 'penyusun'] as $role) {
            $u = $this->user($role, mfa: true);
            $this->from('/masuk')->masuk($u)->assertRedirect('/masuk')->assertSessionHas('mfa_login')->assertSessionHasErrors('email');
            $this->assertGuest();
        }
        $this->withSession(['mfa_login' => true])->get('/masuk')->assertSee('/admin/login', false)->assertSee('Lanjut ke halaman verifikasi 2FA');
    }

    public function test_password_salah_akun_ber2fa_tetap_pesan_biasa(): void
    {
        $u = $this->user('admin', mfa: true);
        $this->from('/masuk')->post('/masuk', ['email' => $u->email, 'password' => 'salah-sekali'])
            ->assertSessionMissing('mfa_login')->assertSessionHasErrors(['email' => 'Email atau password salah.']);
    }

    public function test_akun_panel_tanpa_2fa_dan_mahasiswa_ber2fa_tetap_lewat_situs(): void
    {
        $this->masuk($this->user('penyusun'))->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_respons_login_dan_keluar_panel(): void
    {
        $this->assertInstanceOf(PanelLoginResponse::class, app(LoginResponse::class));
        $this->assertInstanceOf(PanelLogoutResponse::class, app(LogoutResponse::class));
        $this->assertSame(url('/masuk'), app(LogoutResponse::class)->toResponse(Request::create('/'))->getTargetUrl());

        foreach (['penyusun' => '/', 'admin' => '/admin'] as $role => $to) {
            $this->actingAs($u = $this->user($role));
            $req = Request::create('/admin/login');
            $req->setLaravelSession($s = app('session.store'));
            $req->setUserResolver(fn () => $u);
            $s->put('url.intended', url('/admin'));
            $this->assertSame(url($to), app(LoginResponse::class)->toResponse($req)->getTargetUrl(), $role);
        }
    }

    public function test_fitur_kontributor_satu_pintu_di_menu_kontribusi(): void
    {
        $labels = fn (User $u) => array_column(AccountMenu::items($u), 'label');
        foreach (['mahasiswa', 'penyusun', 'admin'] as $role) {
            $l = $labels($this->user($role));
            $this->assertSame(1, count(array_filter($l, fn ($x) => str_contains($x, 'Kontribusi'))), $role);
            foreach (['Unduh ekstensi', 'Susun soal', 'Kontribusi soal'] as $gone) {
                $this->assertNotContains($gone, $l, "$role: $gone");
            }
            $this->assertSame($role === 'admin', in_array('Panel admin', $l, true), $role);
        }
        // Dari halaman Kontribusi, kontributor menjangkau ekstensi, panel Susun soal, dan sambungan ekstensi.
        $this->actingAs($this->user('penyusun'))->get('/kontribusi')->assertOk()
            ->assertSee('/kontribusi/ekstensi', false)->assertSee('/admin/questions', false)->assertSee('/kontribusi/sambungkan', false);
    }
}

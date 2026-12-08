<?php

namespace Tests\Feature;

use App\Filament\Auth\SetUpMultiFactorOrSkip;
use App\Http\Middleware\EnsureMfaEnabledOrSkipped;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Tests\TestCase;

/** Pemasangan 2FA panel opsional: setelah login boleh "Lewati untuk sekarang" (per sesi). */
class AdminMfaSkipTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'admin'])->save();

        return $u;
    }

    private function pass(User $u, array $session = []): bool
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($u);
        $req = Request::create('/admin');
        $store = app('session.store');
        $store->flush();
        foreach ($session as $k => $v) {
            $store->put($k, $v);
        }
        $req->setLaravelSession($store);
        try {
            $res = (new EnsureMfaEnabledOrSkipped)->handle($req, fn () => response('ok'));
        } catch (\Symfony\Component\Routing\Exception\RouteNotFoundException) {
            // Di lingkungan uji UO_MFA_REQUIRED=false, jadi rute halaman pemasangan tidak terdaftar:
            // sampai ke pembuatan URL pengalihan = tidak diloloskan.
            return false;
        }

        return $res->getContent() === 'ok';
    }

    public function test_panel_memakai_halaman_dan_middleware_yang_bisa_dilewati(): void
    {
        $panel = Filament::getPanel('admin');
        $this->assertSame(SetUpMultiFactorOrSkip::class, $panel->getSetUpRequiredMultiFactorAuthenticationRouteAction());
        $this->assertSame(EnsureMfaEnabledOrSkipped::class, $panel->getMultiFactorAuthenticationRequiredMiddleware());
    }

    public function test_tanpa_2fa_diarahkan_ke_pemasangan_kecuali_sudah_melewati_di_sesi_ini(): void
    {
        $a = $this->admin();
        $this->assertFalse($this->pass($a), 'belum memilih apa pun: diarahkan ke halaman pemasangan');
        $this->assertTrue($this->pass($a, [SetUpMultiFactorOrSkip::SESSION_KEY => $a->id]), 'sudah melewati di sesi ini');
        $this->assertFalse($this->pass($a, [SetUpMultiFactorOrSkip::SESSION_KEY => $a->id + 999]), 'tanda milik pengguna lain tidak berlaku');
        $a->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        $this->assertTrue($this->pass($a->fresh()), '2FA aktif: lolos');
    }

    public function test_tombol_lewati_menyimpan_tanda_sesi_dan_kembali_ke_panel(): void
    {
        $a = $this->admin();
        Filament::setCurrentPanel('admin');
        Livewire::actingAs($a)->test(SetUpMultiFactorOrSkip::class)
            ->assertSee('Lewati untuk sekarang')
            ->callAction('skip')
            ->assertRedirect();
        $this->assertSame($a->id, session(SetUpMultiFactorOrSkip::SESSION_KEY));
    }

    public function test_halaman_pemasangan_langsung_dilewati_bila_2fa_aktif_atau_sudah_memilih_lewati(): void
    {
        $a = $this->admin();
        Filament::setCurrentPanel('admin');
        session([SetUpMultiFactorOrSkip::SESSION_KEY => $a->id]);
        Livewire::actingAs($a)->test(SetUpMultiFactorOrSkip::class)->assertRedirect();
        session()->forget(SetUpMultiFactorOrSkip::SESSION_KEY);
        $a->saveAppAuthenticationSecret('JBSWY3DPEHPK3PXP');
        Livewire::actingAs($a->fresh())->test(SetUpMultiFactorOrSkip::class)->assertRedirect();
    }
}

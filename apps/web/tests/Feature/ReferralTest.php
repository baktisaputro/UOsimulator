<?php

namespace Tests\Feature;

use App\Filament\Resources\ReferralCodes\Pages\CreateReferralCode;
use App\Filament\Resources\ReferralCodes\Pages\ListReferralCodes;
use App\Filament\Resources\Referrals\Pages\ListReferrals;
use App\Models\QuestionAudit;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use App\Support\Referrals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Livewire\Livewire;
use Tests\TestCase;

/** PRD §4.8: kode undangan & atribusi (tanpa imbalan). */
class ReferralTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'mahasiswa', array $attrs = []): User
    {
        return tap(User::factory()->create($attrs), fn ($u) => $u->forceFill(['role' => $role, 'profiled_at' => now()])->save());
    }

    private function register(array $extra = [], string $email = 'baru@contoh.id')
    {
        return $this->post('/daftar', ['name' => 'Baru', 'email' => $email, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'accept_tos' => 1] + $extra);
    }

    public function test_kode_personal_unik_format_dan_halaman_undang(): void
    {
        $a = $this->user();
        $this->actingAs($a)->get('/undang')->assertOk()->assertSee('Salin tautan')->assertSee('0');
        $code = ReferralCode::where('user_id', $a->id)->first();
        $this->assertMatchesRegularExpression('/^UO-[ABCDEFGHJKMNPQRSTUVWXYZ2-9]{6}$/', $code->code);
        $this->actingAs($a)->get('/undang')->assertSee(url('/r/'.$code->code));
        $this->assertSame(1, ReferralCode::where('user_id', $a->id)->count()); // tidak dibuat ulang
    }

    public function test_daftar_lewat_tautan_pendek_tercatat_via_link_dan_pengundang_diberi_tahu(): void
    {
        $a = $this->user();
        $code = Referrals::personalCode($a)->code;
        $this->get('/r/'.strtolower($code))->assertRedirect('/daftar?ref='.$code);
        $this->get('/daftar')->assertSee('value="'.$code.'"', false); // terisi dari sesi
        $this->register(['ref' => $code])->assertRedirect('/profil')->assertSessionHas('status', 'Anda bergabung lewat undangan.');
        $r = Referral::first();
        $this->assertSame('link', $r->attributed_via);
        $this->assertSame($a->id, $r->inviter_id);
        $this->assertSame(1, $a->notifications()->where('type_code', 'afiliasi.teman_daftar')->count());
        // pengundang hanya melihat angka, tanpa identitas
        $this->flushSession();
        $page = $this->actingAs($a)->get('/undang')->assertOk();
        $this->assertSame(1, Referrals::invitedCount($a));
        $page->assertDontSee('baru@contoh.id');
    }

    public function test_kolom_form_dan_kode_tidak_berlaku_tidak_menggagalkan_pendaftaran(): void
    {
        $a = $this->user();
        $code = Referrals::personalCode($a)->code;
        $this->register(['ref' => ' '.strtolower($code).' '])->assertRedirect('/profil');
        $this->assertSame('form', Referral::first()->attributed_via);
        Auth::logout();

        $this->register(['ref' => 'UO-ZZZZZZ'], 'dua@contoh.id')->assertRedirect('/profil')->assertSessionHas('status', fn ($m) => str_contains($m, 'tetap dibuat'));
        $this->assertNotNull(User::where('email', 'dua@contoh.id')->first());
        $this->assertSame(1, Referral::count());
        Auth::logout();

        // kampanye nonaktif, kedaluwarsa, kuota habis
        $off = ReferralCode::create(['code' => 'K-OFF', 'type' => 'campaign', 'label' => 'Off', 'active' => false]);
        $exp = ReferralCode::create(['code' => 'K-EXP', 'type' => 'campaign', 'label' => 'Exp', 'expires_at' => now()->subDay()]);
        $full = ReferralCode::create(['code' => 'K-FULL', 'type' => 'campaign', 'label' => 'Full', 'max_uses' => 1]);
        foreach (['K-OFF', 'K-EXP', 'K-FULL', 'K-FULL'] as $i => $c) {
            $this->register(['ref' => $c], "k$i@contoh.id")->assertRedirect('/profil');
            Auth::logout();
        }
        $this->assertSame(0, $off->referrals()->count());
        $this->assertSame(0, $exp->referrals()->count());
        $this->assertSame(1, $full->referrals()->count());
        $this->assertNull(Referral::where('code_id', $full->id)->first()->inviter_id); // kampanye tanpa pemilik
    }

    public function test_profil_sekali_dalam_jendela_tolak_diri_sendiri_dan_siklus(): void
    {
        $a = $this->user();
        $b = $this->user();
        $codeA = Referrals::personalCode($a)->code;
        $codeB = Referrals::personalCode($b)->code;
        $this->actingAs($b)->get('/profil')->assertSee('Punya kode undangan?');
        $this->actingAs($b)->post('/profil/kode-undangan', ['ref' => $codeB])->assertSessionHasErrors('ref');
        $this->actingAs($b)->post('/profil/kode-undangan', ['ref' => $codeA])->assertSessionHas('status');
        $this->assertSame('profile', Referral::where('invitee_id', $b->id)->value('attributed_via'));
        // kedua kalinya ditolak; tampilan profil berubah
        $this->actingAs($b)->post('/profil/kode-undangan', ['ref' => $codeA])->assertSessionHasErrors('ref');
        $this->actingAs($b)->get('/profil')->assertSee('Anda bergabung lewat undangan')->assertDontSee($a->name);
        // siklus: A memakai kode B padahal B diundang A
        $this->actingAs($a)->post('/profil/kode-undangan', ['ref' => $codeB])->assertSessionHasErrors('ref');
        $this->assertSame(1, Referral::count());
        // di luar jendela waktu
        $c = $this->user('mahasiswa', ['created_at' => now()->subDays(30)]);
        $this->actingAs($c)->post('/profil/kode-undangan', ['ref' => $codeA])->assertSessionHasErrors('ref');
        $this->actingAs($c)->get('/profil')->assertDontSee('Punya kode undangan?');
    }

    public function test_admin_kampanye_lekatkan_batalkan_csv_audit_dan_otorisasi(): void
    {
        $admin = $this->user('admin');
        $k = $this->user('penyusun');
        $this->actingAs($k)->get('/admin/afiliasi-kode')->assertForbidden();
        $this->actingAs($k)->get('/admin/afiliasi-atribusi')->assertForbidden();

        Livewire::actingAs($admin)->test(CreateReferralCode::class)
            ->fillForm(['label' => 'Pokjar Bandung', 'source_note' => 'grup', 'max_uses' => 50, 'active' => true])->call('create')->assertHasNoFormErrors();
        $camp = ReferralCode::where('type', 'campaign')->first();
        $this->assertMatchesRegularExpression('/^K-[A-Z2-9]{8}$/', $camp->code);

        $m = $this->user();
        Livewire::actingAs($admin)->test(ListReferrals::class)
            ->callAction('assign', ['email' => $m->email, 'code' => strtolower($camp->code), 'reason' => 'Koreksi: lupa isi kode'])->assertHasNoActionErrors();
        $r = Referral::where('invitee_id', $m->id)->first();
        $this->assertSame('admin', $r->attributed_via);
        $this->actingAs($m)->get('/profil')->assertSee('Pokjar Bandung');

        Livewire::actingAs($admin)->test(ListReferrals::class)
            ->callTableAction('void', $r, ['reason' => 'Akun ganda terdeteksi'])->assertHasNoTableActionErrors();
        $this->assertSame('void', $r->fresh()->status);
        $this->assertSame(2 + 1, QuestionAudit::where('action', 'afiliasi')->count()); // buat kode, lekatkan, batalkan

        Livewire::actingAs($admin)->test(ListReferralCodes::class)->assertCanSeeTableRecords([$camp])->callAction('csv')->assertFileDownloaded();
        Livewire::actingAs($admin)->test(ListReferrals::class)->callAction('csv')->assertFileDownloaded();
    }

    public function test_tanda_kecurigaan_dan_skema_tanpa_imbalan(): void
    {
        config(['afiliasi.suspicious_per_hour' => 2]);
        $camp = ReferralCode::create(['code' => 'K-RAMAI', 'type' => 'campaign', 'label' => 'Ramai']);
        foreach (range(1, 3) as $i) {
            Referrals::attach($this->user(), 'K-RAMAI', 'form');
        }
        $this->assertSame([$camp->id], Referrals::suspiciousCodeIds());
        $cols = array_merge(\Schema::getColumnListing('referrals'), \Schema::getColumnListing('referral_codes'));
        foreach ($cols as $c) {
            $this->assertDoesNotMatchRegularExpression('/reward|trial|credit|purchase|imbalan|komisi/i', $c);
        }
    }

    public function test_pendaftaran_menyimpan_versi_syarat_terbaru(): void
    {
        $this->register()->assertRedirect('/profil');
        $this->assertSame(config('kontributor.tos_version'), User::first()->terms_accepted_version);
        $this->get('/syarat')->assertSee('Kode undangan');
    }
}

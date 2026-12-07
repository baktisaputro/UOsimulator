<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\ActiveSession;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** PRD §4.9 A: sesi latihan berjalan per perangkat. */
class DeviceSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $u;

    protected function setUp(): void
    {
        parent::setUp();
        ImportBanks::importBank(json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true), 'published');
        $this->u = User::factory()->create();
        $this->u->courses()->attach(Course::where('code', 'EKMA4483')->first());
    }

    private function dev(string $d): static
    {
        $this->flushHeaders();
        $this->defaultCookies = [];
        $this->unencryptedCookies = [];

        return $this->actingAs($this->u)->withCredentials()->withUnencryptedCookie('uo_dev', str_pad($d, 24, 'x'));
    }

    private function putSession(string $d, string $sid, int $pos = 0)
    {
        return $this->dev($d)->putJson('/api/active', ['s' => ['id' => $sid, 'code' => 'EKMA4483', 'pos' => $pos, 'answers' => ['a' => 1], 'qids' => ['a', 'b']]]);
    }

    public function test_dua_perangkat_tidak_saling_menimpa(): void
    {
        $this->putSession('hp', 's1', 3)->assertNoContent();
        $this->putSession('laptop', 's2', 7)->assertNoContent();
        $this->assertSame(2, ActiveSession::count());

        $hp = $this->dev('hp')->getJson('/api/bootstrap')->json();
        $this->assertSame(['s1', 3], [$hp['active']['id'], $hp['active']['pos']]);
        $this->assertCount(1, $hp['otherSessions']);
        $this->assertSame(['EKMA4483', 1, 2, false], [$hp['otherSessions'][0]['code'], $hp['otherSessions'][0]['answered'], $hp['otherSessions'][0]['total'], $hp['otherSessions'][0]['mine']]);
        $this->assertArrayNotHasKey('answers', $hp['otherSessions'][0], 'sesi perangkat lain hanya ringkasan');
        $this->assertSame('s2', $this->dev('laptop')->getJson('/api/bootstrap')->json('active.id'));

        $this->dev('hp')->deleteJson('/api/active')->assertNoContent();
        $this->assertSame(['laptop'], ActiveSession::pluck('device_id')->map(fn ($d) => rtrim($d, 'x'))->all());
    }

    public function test_batas_sesi_per_akun_menghapus_yang_terlama(): void
    {
        config(['simulator.max_active_sessions' => 3]);
        foreach (['a', 'b', 'c'] as $i => $d) {
            $this->travel($i)->minutes();
            $this->putSession($d, "s$d")->assertNoContent();
        }
        $this->travel(5)->minutes();
        $this->putSession('d', 'sd')->assertNoContent();
        $this->assertEqualsCanonicalizing(['sb', 'sc', 'sd'], ActiveSession::pluck('sid')->all());
    }

    public function test_lanjutkan_dari_perangkat_lain_menukar_tanpa_kehilangan_sesi(): void
    {
        $this->putSession('hp', 's1', 3)->assertNoContent();
        $this->putSession('laptop', 's2', 7)->assertNoContent();
        $hpRow = ActiveSession::where('sid', 's1')->first();

        $d = $this->dev('laptop')->postJson("/api/active/{$hpRow->id}/ambil")->assertOk()->json();
        $this->assertSame('s1', $d['active']['id']);
        $this->assertCount(1, $d['otherSessions']);
        $this->assertSame(2, ActiveSession::count(), 'sesi laptop tidak hilang, pindah ke perangkat hp');
        $this->assertSame('s2', $this->dev('hp')->getJson('/api/bootstrap')->json('active.id'));

        // HP yang masih membuka s1 tidak boleh menimpa: 409.
        $this->putSession('hp', 's1', 9)->assertStatus(409)->assertJson(['moved' => true]);
        $this->assertSame(3, ActiveSession::where('sid', 's1')->first()->data['pos']);
    }

    public function test_hapus_sesi_tertentu_hanya_milik_sendiri(): void
    {
        $this->putSession('hp', 's1')->assertNoContent();
        $id = ActiveSession::first()->id;
        $lain = User::factory()->create();
        $this->actingAs($lain)->deleteJson("/api/active/$id")->assertNotFound();
        $this->actingAs($lain)->postJson("/api/active/$id/ambil")->assertNotFound();
        $this->dev('laptop')->deleteJson("/api/active/$id")->assertNoContent();
        $this->assertSame(0, ActiveSession::count());
    }

    public function test_sesi_lama_sebelum_migrasi_bisa_dilanjutkan_dari_perangkat_mana_pun(): void
    {
        $row = ActiveSession::create(['user_id' => $this->u->id, 'device_id' => ActiveSession::LEGACY, 'sid' => 'lama', 'data' => ['id' => 'lama', 'code' => 'EKMA4483', 'qids' => []]]);
        $this->assertSame('lama', $this->dev('baru')->getJson('/api/bootstrap')->json('otherSessions.0.code') ? 'lama' : null);
        $this->dev('baru')->postJson("/api/active/{$row->id}/ambil")->assertOk()->assertJsonPath('active.id', 'lama');
        $this->assertSame(str_pad('baru', 24, 'x'), $row->fresh()->device_id);
    }

    public function test_halaman_memberi_cookie_perangkat_yang_tidak_dienkripsi(): void
    {
        $r = $this->actingAs($this->u)->get('/')->assertOk();
        $c = collect($r->headers->getCookies())->firstWhere(fn ($c) => $c->getName() === 'uo_dev');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9]{24}$/', $c->getValue());
        $this->assertTrue($c->isHttpOnly());
        $this->actingAs($this->u)->withUnencryptedCookie('uo_dev', str_repeat('k', 24))->get('/')->assertOk()->assertCookieMissing('uo_dev');
    }
}

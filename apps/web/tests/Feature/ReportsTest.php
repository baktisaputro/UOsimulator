<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Pages\Reports as ReportsPage;
use App\Models\Attempt;
use App\Models\Course;
use App\Models\User;
use App\Support\Reports;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportsTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        ImportBanks::importBank(json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true), 'published');
        $this->course = Course::first();
    }

    private function user(string $role = 'mahasiswa', string $pw = 'rahasia123'): User
    {
        return tap(User::factory()->create(['password' => $pw]), fn ($u) => $u->forceFill(['role' => $role])->save());
    }

    private function attempt(User $u, float $score, array $qids, array $wrong, array $byMod, string $ago = '1 day'): Attempt
    {
        return Attempt::create(['user_id' => $u->id, 'course_id' => $this->course->id, 'client_id' => 'h'.uniqid(), 'mode' => 'ujian', 'score' => $score,
            'finished_at' => now()->sub($ago), 'data' => ['qids' => $qids, 'wrongIds' => $wrong, 'byMod' => $byMod, 'correct' => count($qids) - count($wrong), 'total' => count($qids)]]);
    }

    public function test_angka_laporan(): void
    {
        $a = $this->user();
        $b = $this->user();
        $this->attempt($a, 20, ['EB-001', 'EB-002'], ['EB-001', 'EB-002'], ['1' => ['c' => 0, 't' => 2]], '3 days');
        $this->attempt($a, 80, ['EB-001', 'EB-002'], ['EB-001'], ['1' => ['c' => 1, 't' => 2]]);
        $this->attempt($b, 50, ['EB-001', 'EB-003'], ['EB-001'], ['1' => ['c' => 1, 't' => 2]]);
        $this->attempt($b, 90, ['EB-001'], [], ['1' => ['c' => 1, 't' => 1]], '60 days'); // di luar 30 hari

        $r = Reports::lastDays(30);
        $o = $r->overview();
        $this->assertSame([3, 2, 50.0, 67], [$o['sessions'], $o['active_students'], (float) $o['avg_score'], (int) $o['pass_rate']]);

        $this->assertSame(['correct' => 2, 'total' => 6, 'pct' => 33], array_intersect_key($r->modules($this->course)[0], array_flip(['correct', 'total', 'pct'])));

        $h = collect($r->hardestQuestions($this->course))->keyBy('id');
        $this->assertSame(100, $h['EB-001']['rate']);   // salah 3 dari 3
        $this->assertFalse($h->has('EB-002'));           // baru muncul 2x (< 3)

        $s = collect($r->students())->keyBy('user_id');
        $this->assertSame([2, 50.0, 80.0, 60.0], [$s[$a->id]['sessions'], (float) $s[$a->id]['avg_score'], $s[$a->id]['last_score'], $s[$a->id]['trend']]);
    }

    public function test_login_mengarahkan_sesuai_peran(): void
    {
        $adm = $this->user('admin');
        $this->post('/masuk', ['email' => $adm->email, 'password' => 'rahasia123'])->assertRedirect('/admin');
        $this->post('/keluar');
        $mhs = $this->user();
        $this->post('/masuk', ['email' => $mhs->email, 'password' => 'rahasia123'])->assertRedirect('/');
    }

    public function test_mahasiswa_tidak_diarahkan_ke_tujuan_admin(): void
    {
        $mhs = $this->user();
        $this->get('/admin/laporan'); // tamu: tujuan tersimpan
        $this->post('/masuk', ['email' => $mhs->email, 'password' => 'rahasia123'])->assertRedirect('/');
    }

    public function test_admin_membuka_dasbor_laporan_riwayat(): void
    {
        $this->actingAs($this->user('admin'));
        $this->get('/admin')->assertOk()->assertSee('Dasbor manajemen');
        $this->get('/admin/laporan')->assertOk();
        $this->get('/admin/attempts')->assertOk();
    }

    public function test_penyusun_tidak_bisa_membuka_laporan_dan_riwayat(): void
    {
        $this->actingAs($this->user('penyusun'));
        $this->get('/admin')->assertOk();
        $this->get('/admin/laporan')->assertForbidden();
        $this->get('/admin/attempts')->assertForbidden();
    }

    public function test_halaman_laporan_filter_dan_csv(): void
    {
        $a = $this->user();
        $this->attempt($a, 40, ['EB-001', 'EB-002', 'EB-003'], ['EB-001'], ['1' => ['c' => 2, 't' => 3]]);
        $this->actingAs($this->user('admin'));
        Livewire::test(ReportsPage::class)->set('course', (string) $this->course->id)
            ->assertSee('Penguasaan per modul')->assertSee($a->email)
            ->callAction('csvStudents')->assertFileDownloaded();
    }

    public function test_log_error_klien(): void
    {
        $this->actingAs($this->user())->postJson('/api/client-log', ['where' => 'boot', 'message' => 'uji'])->assertNoContent();
    }
}

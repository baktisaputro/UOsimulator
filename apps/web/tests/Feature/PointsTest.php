<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\PointRules\Pages\CreatePointRule;
use App\Filament\Resources\Points\Pages\ListPoints;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Course;
use App\Models\PointEntry;
use App\Models\PointRule;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use App\Support\Points;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use LogicException;
use Tests\TestCase;

/** PRD §4.6: poin kontribusi — perolehan, penundaan, penarikan, batas, saldo. */
class PointsTest extends TestCase
{
    use RefreshDatabase;

    private Course $ekma;

    private User $admin;

    private User $k;

    private int $seq = 900;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        $this->ekma = Course::where('code', 'EKMA4483')->first();
        $this->admin = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'admin'])->save());
        $this->k = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'penyusun'])->save());
        $this->k->contributorCourses()->attach($this->ekma);
    }

    /** Soal valid milik kontributor, berstatus perlu ditinjau. */
    private function draft(string $type = 'single', ?string $text = null): Question
    {
        $this->actingAs($this->k);
        $body = match ($type) {
            'essay' => ['q' => $text ?? 'Jelaskan '.$this->seq, 'model' => 'Jawaban model', 'rubric' => ['a', 'b']],
            'combo' => ['q' => $text ?? 'Kombinasi '.$this->seq, 'stmts' => ['p1', 'p2', 'p3', 'p4'], 'ans' => 0, 'exp' => 'x'],
            default => ['q' => $text ?? 'Soal unik nomor '.$this->seq, 'opts' => ['a', 'b', 'c', 'd'], 'ans' => 1, 'exp' => 'Pembahasan'],
        };
        $q = Question::create(['course_id' => $this->ekma->id, 'ext_id' => 'K-'.$this->seq++, 'type' => $type, 'mod' => 1, 'kb' => 1,
            'topic' => 't', 'diff' => 2, 'status' => Question::REVIEW, 'author_id' => $this->k->id, 'body' => $body, 'src' => 'Modul 1 KB 1 (hlm. 1.2)']);
        $this->assertTrue($q->isValid(), implode('; ', $q->issues ?? []));

        return $q;
    }

    private function publish(Question $q): void
    {
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('publish', $q);
        $this->assertSame(Question::PUBLISHED, $q->fresh()->status);
    }

    public function test_soal_terbit_memberi_poin_tertunda_sesuai_aturan(): void
    {
        $q = $this->draft('single');
        $this->assertSame(0, PointEntry::count()); // diajukan saja: tanpa poin
        $this->publish($q);
        $e = PointEntry::sole();
        $this->assertSame([$this->k->id, 10, 'soal_terbit', $q->id], [$e->user_id, $e->delta, $e->reason, $e->question_id]);
        $this->assertTrue($e->available_at->between(now()->addDays(14)->subMinute(), now()->addDays(14)->addMinute()));
        $this->assertSame(['available' => 0, 'pending' => 10], Points::balance($this->k));

        $this->travel(15)->days();
        $this->assertSame(['available' => 10, 'pending' => 0], Points::balance($this->k));

        $this->publish($this->draft('essay'));
        $this->assertSame(20, PointEntry::latest('id')->first()->delta);
    }

    public function test_tidak_ada_poin_untuk_ditolak_tidak_valid_duplikat_review_sendiri_dan_soal_admin(): void
    {
        // dikembalikan ke draf (ditolak)
        $q = $this->draft();
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('sendBack', $q, ['note' => 'Kurang jelas']);
        // tidak valid: tidak bisa diterbitkan, dan bila dipaksa pun tanpa poin
        $bad = $this->draft();
        $bad->forceFill(['issues' => ['kunci kosong']])->saveQuietly();
        $this->assertNull(Points::onPublished($bad->fresh()));
        // duplikat teks dalam MK yang sama
        $a = $this->draft('single', 'Teks   sama persis');
        $b = $this->draft('single', 'teks sama persis');
        $this->publish($a);
        $this->publish($b);
        $this->assertSame(1, PointEntry::count());
        $this->assertSame($a->id, PointEntry::sole()->question_id);
        // soal yang ditulis admin sendiri
        $this->actingAs($this->admin);
        $own = Question::where('course_id', $this->ekma->id)->where('status', 'published')->first();
        $own->forceFill(['author_id' => $this->admin->id, 'status' => 'review'])->saveQuietly();
        $this->publish($own);
        // review diri sendiri (kontributor yang juga peninjau)
        $self = $this->draft();
        $self->forceFill(['reviewer_id' => $this->k->id])->saveQuietly();
        $this->assertNull(Points::onPublished($self->fresh()));
        $this->assertSame(1, PointEntry::count());
    }

    public function test_menarik_soal_menambah_baris_negatif_tanpa_mengubah_baris_lama(): void
    {
        $q = $this->draft();
        $this->publish($q);
        $orig = PointEntry::sole()->toArray();
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('withdraw', $q, ['note' => 'Kunci salah']);
        $this->assertSame(2, PointEntry::count());
        $neg = PointEntry::latest('id')->first();
        $this->assertSame([-10, 'soal_ditarik'], [$neg->delta, $neg->reason]);
        $this->assertStringContainsString('Kunci salah', $neg->note);
        $this->assertEquals($orig, PointEntry::oldest('id')->first()->toArray());
        $this->assertSame(['available' => 0, 'pending' => 0], Points::balance($this->k)); // poin masih tertunda → ikut batal di tertunda

        // dipulihkan & diterbitkan ulang: poin lagi; ditarik lagi: dibatalkan lagi (tidak dobel)
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('sendBack', $q->fresh(), ['note' => 'Diperbaiki']);
        $this->assertSame(2, PointEntry::count()); // sudah net 0, tidak ada baris baru
        $this->publish($q->fresh());
        $this->assertSame(10, Points::netFor($q));
        $this->assertNull(Points::onPublished($q->fresh())); // dipanggil ulang: tidak dobel
        $this->assertSame(10, Points::netFor($q));

        // poin yang sudah tersedia lalu ditarik → saldo tersedia berkurang (boleh negatif)
        $this->travel(20)->days();
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('withdraw', $q->fresh(), ['note' => 'Melanggar']);
        $this->assertSame(0, Points::balance($this->k)['available']);
    }

    public function test_buku_besar_tidak_bisa_diubah_atau_dihapus(): void
    {
        $this->publish($q = $this->draft());
        $e = PointEntry::sole();
        try {
            $e->update(['delta' => 999]);
            $this->fail('update harus ditolak');
        } catch (LogicException) {
        }
        try {
            $e->delete();
            $this->fail('delete harus ditolak');
        } catch (LogicException) {
        }
        $this->assertSame(10, PointEntry::sole()->delta);
        foreach (Route::getRoutes() as $r) {
            $this->assertFalse(str_contains($r->uri(), 'poin') && array_intersect($r->methods(), ['PUT', 'PATCH', 'DELETE']), $r->uri());
        }
    }

    public function test_batas_harian_dan_mingguan(): void
    {
        $this->travelTo(now()->addWeek()->startOfWeek()->addHours(10)); // Senin depan
        PointRule::create(['reason' => 'batas_harian', 'points' => 25, 'effective_from' => now()->subMinute()]);
        PointRule::create(['reason' => 'batas_mingguan', 'points' => 40, 'effective_from' => now()->subMinute()]);
        $this->publish($this->draft());
        $this->publish($this->draft());
        $this->publish($this->draft()); // 10+10+5 (dibatasi)
        $this->publish($this->draft()); // 0: tidak ada baris
        $this->assertSame([10, 10, 5], PointEntry::orderBy('id')->pluck('delta')->all());
        $this->assertStringContainsString('Dibatasi', PointEntry::latest('id')->first()->note);
        $this->travel(1)->days();
        $this->publish($this->draft());
        $this->publish($this->draft()); // mingguan: sisa 15 → 10 + 5
        $this->assertSame(40, (int) PointEntry::sum('delta'));
        $this->travelTo(now()->addWeek()->startOfWeek()->addHour());
        $this->publish($this->draft());
        $this->assertSame(50, (int) PointEntry::sum('delta'));
    }

    public function test_penyesuaian_admin_wajib_alasan_dan_masuk_audit_log(): void
    {
        Livewire::actingAs($this->admin)->test(ListPoints::class)
            ->callAction('adjust', ['user_id' => $this->k->id, 'delta' => 30, 'note' => ''])->assertHasActionErrors(['note']);
        Livewire::actingAs($this->admin)->test(ListPoints::class)
            ->callAction('adjust', ['user_id' => $this->k->id, 'delta' => 30, 'note' => 'Kompensasi soal yang hilang'])->assertHasNoActionErrors();
        $e = PointEntry::sole();
        $this->assertSame([30, 'penyesuaian_admin', $this->admin->id], [$e->delta, $e->reason, $e->created_by]);
        $this->assertSame(['available' => 30, 'pending' => 0], Points::balance($this->k));
        $this->assertTrue(QuestionAudit::where('action', 'poin')->where('note', 'Kompensasi soal yang hilang')->exists());
        Livewire::actingAs($this->admin)->test(ListPoints::class)->assertCanSeeTableRecords(PointEntry::query()->limit(1)->get()->map(fn ($r) => $r))->assertSee($this->k->name);
    }

    public function test_aturan_berversi_nilai_baru_berlaku_tanpa_mengubah_lama(): void
    {
        $this->travel(1)->days(); // aturan bawaan sudah berlaku sejak kemarin
        Livewire::actingAs($this->admin)->test(CreatePointRule::class)
            ->fillForm(['reason' => 'soal_terbit', 'question_type' => 'single', 'points' => 12, 'effective_from' => now()])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame(12, PointRule::value('soal_terbit', 'single'));
        $this->assertSame(2, PointRule::where('reason', 'soal_terbit')->where('question_type', 'single')->count());
        $this->assertTrue(QuestionAudit::where('action', 'poin')->exists());
        $this->publish($this->draft());
        $this->assertSame(12, PointEntry::sole()->delta);
    }

    public function test_halaman_poin_hanya_untuk_pemiliknya(): void
    {
        $this->publish($this->draft());
        $other = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'penyusun'])->save());
        $mhs = User::factory()->create();
        $this->actingAs($this->k)->get('/kontribusi')->assertOk()->assertSee('class="card pts"', false)->assertSee('+10');
        $this->actingAs($other)->get('/kontribusi')->assertOk()->assertSee('class="card pts"', false)->assertDontSee('+10');
        // Periksa kartu poinnya, bukan frasa: teks Perjanjian Kontributor (tampil untuk calon kontributor) juga memuat judul "Poin kontribusi".
        $this->actingAs($mhs)->get('/kontribusi')->assertOk()->assertDontSee('class="card pts"', false);
        $this->actingAs($this->k)->get('/admin/poin')->assertForbidden();
        $this->actingAs($this->admin)->get('/admin/poin')->assertOk();
    }
}

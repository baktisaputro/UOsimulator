<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuditValidationTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        ImportBanks::importBank(json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true), 'published');
        $this->course = Course::where('code', 'EKMA4483')->first();
    }

    private function user(string $role): User
    {
        $u = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => $role])->save());
        if ($role === 'penyusun') {
            // seperti penyusun lama yang dibackfill migrasi §4.5: boleh semua MK yang ada
            $u->contributorCourses()->sync(\App\Models\Course::pluck('id'));
            \App\Support\Contributor::acceptAgreement($u);
        }

        return $u;
    }

    public function test_impor_tercatat_dan_semua_soal_bawaan_valid(): void
    {
        $n = $this->course->questions()->count();
        $this->assertSame($n, QuestionAudit::where('action', 'imported')->count());
        $this->assertSame(0, Question::whereNotNull('issues')->count());
        $this->assertSame('sistem', QuestionAudit::first()->user_name);
    }

    public function test_perubahan_dan_status_tercatat_dengan_pelaku_dan_selisih(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin);
        $q = $this->course->questions()->where('type', 'single')->first();

        $q->update(['body' => ['exp' => 'Pembahasan baru.'] + $q->body, 'diff' => $q->diff === 3 ? 1 : 3]);
        $a = QuestionAudit::latest('id')->first();
        $this->assertSame(['updated', $admin->name], [$a->action, $a->user_name]);
        $this->assertEqualsCanonicalizing(['body.exp', 'diff'], array_keys($a->changes));
        $this->assertSame('Pembahasan baru.', $a->changes['body.exp'][1]);

        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->callAction('sendBack', ['note' => 'Kunci perlu dicek']);
        $a = QuestionAudit::latest('id')->first();
        $this->assertSame(['status', 'Kunci perlu dicek'], [$a->action, $a->note]);
        $this->assertSame(['published', 'draft'], $a->changes['status']);

        $q->update([]); // tanpa perubahan: tidak ada catatan baru
        $this->assertSame($a->id, QuestionAudit::latest('id')->first()->id);

        $id = $q->id;
        $q->delete();
        $a = QuestionAudit::latest('id')->first();
        $this->assertSame(['deleted', $id], [$a->action, $a->question_id]);
        $this->assertSame($q->ext_id, $a->changes['snapshot'][0]['id']);
    }

    public function test_soal_tidak_valid_tidak_bisa_terbit_dan_tidak_masuk_simulator(): void
    {
        $this->actingAs($this->user('admin'));
        $q = $this->course->questions()->where('type', 'single')->first();
        $q->update(['status' => Question::DRAFT, 'body' => ['ans' => 9] + $q->body, 'src' => '']);
        $this->assertEqualsCanonicalizing(['Rujukan BMP kosong', 'Kunci pilihan ganda harus satu indeks pilihan yang valid'], $q->fresh()->issues);

        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->assertActionDisabled('publish')
            ->assertSee('Belum valid, tidak bisa diterbitkan');
        Livewire::test(ListQuestions::class)->callTableBulkAction('publishMany', [$q]);
        $this->assertSame(Question::DRAFT, $q->fresh()->status);

        // Soal terbit yang menjadi tidak valid (mis. lewat impor) tidak dikirim ke simulator.
        $q->update(['status' => Question::PUBLISHED]);
        $ids = array_column($this->course->fresh()->toBank()['questions'], 'id');
        $this->assertNotContains($q->ext_id, $ids);

        Livewire::test(ListQuestions::class)->filterTable('valid', false)->assertCanSeeTableRecords([$q])->assertCountTableRecords(1);
    }

    public function test_validator_per_jenis(): void
    {
        $bad = [
            'multiple' => ['ans' => [0, 0]],
            'combo' => ['ans' => 7],
            'cause' => ['ans' => 5],
            'analysis' => ['ans' => [true]],
            'essay' => ['rubric' => []],
        ];
        foreach ($bad as $type => $patch) {
            $q = $this->course->questions()->where('type', $type)->first();
            $this->assertNotNull($q, $type);
            $this->assertSame([], \App\Support\QuestionValidator::check($q), "$type bawaan harus valid");
            $q->body = $patch + $q->body;
            $this->assertNotEmpty(\App\Support\QuestionValidator::check($q), "$type rusak harus terdeteksi");
        }
        $q = $this->course->questions()->first();
        $q->mod = 99;
        $this->assertContains('Modul M99 tidak ada di mata kuliah ini', \App\Support\QuestionValidator::check($q));
    }

    public function test_duplikat_membuat_draf_dengan_id_berikutnya(): void
    {
        $u = $this->user('penyusun');
        $this->actingAs($u);
        $q = $this->course->questions()->orderBy('ext_id')->first();
        $q->forceFill(['status' => Question::DRAFT, 'author_id' => $u->id])->save();
        $expected = \App\Filament\Resources\Questions\QuestionActions::nextId($q);
        $this->assertDoesNotMatchRegularExpression('/^'.preg_quote($expected).'$/', implode(',', $this->course->questions()->pluck('ext_id')->all()));

        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->callAction('duplicate')->assertRedirect();
        $copy = Question::latest('id')->first();
        $this->assertSame($expected, $copy->ext_id);
        $this->assertSame([Question::DRAFT, $u->id, $q->body], [$copy->status, $copy->author_id, $copy->body]);
        $a = QuestionAudit::latest('id')->first();
        $this->assertSame(['duplicated', "Salinan dari {$q->ext_id}"], [$a->action, $a->note]);
    }

    public function test_ambang_per_mk_dikirim_ke_simulator(): void
    {
        $this->assertSame(30, $this->course->toBank()['minScore']);
        $this->course->update(['min_score' => 45]);
        $u = User::factory()->create();
        $u->courses()->attach($this->course);
        $d = $this->actingAs($u)->getJson('/api/bootstrap')->assertOk()->json();
        $this->assertSame(45, $d['banks']['EKMA4483']['minScore']);
    }

    public function test_audit_log_hanya_untuk_admin(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/audit')->assertOk()->assertSee('Diimpor');
        $this->actingAs($this->user('penyusun'))->get('/admin/audit')->assertForbidden();
        $q = $this->course->questions()->first();
        $this->actingAs($this->user('admin'));
        Livewire::test(\App\Filament\Resources\Questions\RelationManagers\AuditsRelationManager::class, ['ownerRecord' => $q, 'pageClass' => EditQuestion::class])
            ->assertOk()->assertCanSeeTableRecords($q->audits()->get())->assertSee('Diimpor');
    }
}

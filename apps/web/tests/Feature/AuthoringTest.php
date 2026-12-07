<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\EditQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Models\Course;
use App\Models\Question;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AuthoringTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $bank = json_decode(file_get_contents(database_path('seeders/banks/ekma4483.json')), true);
        ImportBanks::importBank($bank, 'published');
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

    /** Bentuk state repeater sederhana seperti yang dikirim UI. */
    private function items(array $texts): array
    {
        return array_map(fn ($t) => ['text' => $t], $texts);
    }

    private function singleForm(array $over = []): array
    {
        return array_merge([
            'course_id' => $this->course->id, 'type' => 'single', 'mod' => 1, 'kb' => 1, 'diff' => 2,
            'topic' => 'Uji', 'src' => 'Modul 1 KB 1 (hlm. 1.3)', 'q' => 'Pertanyaan uji?',
            'choices' => [['text' => 'Salah satu', 'correct' => false], ['text' => 'Yang benar', 'correct' => true], ['text' => 'Pengecoh', 'correct' => false]],
            'exp' => 'Karena begitu.',
        ], $over);
    }

    public function test_mahasiswa_tidak_bisa_membuka_panel(): void
    {
        $this->actingAs($this->user('mahasiswa'))->get('/admin')->assertForbidden();
        $this->actingAs($this->user('penyusun'))->get('/admin/questions')->assertOk();
    }

    public function test_penyusun_membuat_soal_pilihan_ganda_sebagai_draf(): void
    {
        $u = $this->user('penyusun');
        $this->actingAs($u);
        Livewire::test(CreateQuestion::class)->fillForm($this->singleForm())->call('create')->assertHasNoFormErrors();

        $q = Question::where('author_id', $u->id)->first();
        $this->assertSame('draft', $q->status);
        $this->assertSame('EKMA4483-N001', $q->ext_id);
        $this->assertSame(['Salah satu', 'Yang benar', 'Pengecoh'], $q->body['opts']);
        $this->assertSame(1, $q->body['ans']);
        // draf tidak muncul di simulator
        $this->assertNotContains('EKMA4483-N001', array_column($this->course->toBank()['questions'], 'id'));
    }

    public function test_validasi_pilihan_ganda_harus_satu_kunci(): void
    {
        $this->actingAs($this->user('penyusun'));
        $form = $this->singleForm(['choices' => [['text' => 'A', 'correct' => true], ['text' => 'B', 'correct' => true]]]);
        Livewire::test(CreateQuestion::class)->fillForm($form)->call('create')->assertHasFormErrors(['choices']);
        $this->assertSame(0, Question::where('status', 'draft')->count());
    }

    public function test_setiap_jenis_soal_tersimpan_dalam_format_simulator(): void
    {
        $this->actingAs($this->user('penyusun'));
        $cases = [
            'multiple' => [['choices' => [['text' => 'A', 'correct' => true], ['text' => 'B', 'correct' => false], ['text' => 'C', 'correct' => true]]], fn ($b) => $b['ans'] === [0, 2]],
            'combo' => [['stmts' => $this->items(['P1', 'P2', 'P3']), 'combo_opts' => $this->items(['1 dan 2', '2 dan 3']), 'ans_combo' => 1], fn ($b) => $b['ans'] === 1 && $b['comboOpts'] === ['1 dan 2', '2 dan 3']],
            'cause' => [['stmt' => 'Pernyataan', 'reason' => 'Alasan', 'ans_cause' => 2, 'q' => null], fn ($b) => $b['ans'] === 2 && $b['stmt'] === 'Pernyataan' && ! isset($b['q'])],
            'analysis' => [['tf_items' => [['text' => 'S1', 'true' => true], ['text' => 'S2', 'true' => false]]], fn ($b) => $b['ans'] === [true, false] && $b['stmts'] === ['S1', 'S2']],
            'essay' => [['model' => 'Jawaban model', 'rubric' => $this->items(['Poin 1', 'Poin 2']), 'exp' => null], fn ($b) => $b['rubric'] === ['Poin 1', 'Poin 2'] && ! isset($b['exp'])],
        ];
        foreach ($cases as $type => [$over, $check]) {
            Livewire::test(CreateQuestion::class)->fillForm($this->singleForm(['type' => $type] + $over))->call('create')->assertHasNoFormErrors();
            $q = Question::where('type', $type)->where('status', 'draft')->latest('id')->first();
            $this->assertTrue($check($q->body), "body $type salah: ".json_encode($q->body));
            // round-trip: form edit terisi lagi dengan benar dan bisa disimpan tanpa perubahan
            Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->call('save')->assertHasNoFormErrors();
            $this->assertEquals($q->body, $q->fresh()->body, "round-trip $type berubah");
        }
    }

    public function test_alur_status_dan_hak_akses(): void
    {
        $pen = $this->user('penyusun');
        $adm = $this->user('admin');
        $this->actingAs($pen);
        Livewire::test(CreateQuestion::class)->fillForm($this->singleForm())->call('create');
        $q = Question::where('status', 'draft')->first();

        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->assertActionHidden('publish')->callAction('submit');
        $this->assertSame('review', $q->fresh()->status);

        $this->actingAs($adm);
        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->callAction('publish');
        $this->assertSame('published', $q->fresh()->status);
        $this->assertContains($q->ext_id, array_column($this->course->fresh()->toBank()['questions'], 'id'));

        // penyusun tidak bisa mengubah soal yang sudah terbit
        $this->actingAs($pen)->get("/admin/questions/{$q->id}/edit")->assertForbidden();

        $this->actingAs($adm);
        Livewire::test(EditQuestion::class, ['record' => $q->getRouteKey()])->callAction('sendBack', ['note' => 'Perbaiki pengecoh']);
        $this->assertSame(['draft', 'Perbaiki pengecoh'], [$q->fresh()->status, $q->fresh()->review_note]);
    }

    public function test_impor_json_oleh_penyusun_hanya_menambah_draf(): void
    {
        $this->actingAs($this->user('penyusun'));
        $before = Question::where('ext_id', 'EB-001')->first()->body;
        $bank = ['code' => 'EKMA4483', 'name' => 'NAMA DIUBAH', 'questions' => [
            ['id' => 'EB-001', 'type' => 'single', 'mod' => 1, 'q' => 'ubah', 'opts' => ['a', 'b'], 'ans' => 0, 'exp' => 'x'],
            ['id' => 'BARU-1', 'type' => 'single', 'mod' => 2, 'q' => 'baru', 'opts' => ['a', 'b'], 'ans' => 1, 'exp' => 'x', 'src' => 'M2'],
        ]];
        $file = \Illuminate\Http\UploadedFile::fake()->createWithContent('bank.json', json_encode($bank));
        Livewire::test(ListQuestions::class)->callAction('import', ['file' => $file])->assertHasNoActionErrors();

        $this->assertSame('draft', Question::where('ext_id', 'BARU-1')->value('status'));
        $this->assertEquals($before, Question::where('ext_id', 'EB-001')->first()->body);
        $this->assertSame('e-Bisnis', $this->course->fresh()->name);
    }
}

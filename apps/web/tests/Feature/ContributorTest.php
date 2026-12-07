<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\ContributorApplications\Pages\ListContributorApplications;
use App\Filament\Resources\ExtensionReleases\Pages\CreateExtensionRelease;
use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ContributorApplication;
use App\Models\Course;
use App\Models\ExtensionRelease;
use App\Models\Question;
use App\Models\User;
use App\Support\Contributor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

/** PRD §4.5: akun kontributor & akses ekstensi. */
class ContributorTest extends TestCase
{
    use RefreshDatabase;

    private Course $ekma;

    private Course $other;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        $this->ekma = Course::where('code', 'EKMA4483')->first();
        $this->other = Course::where('code', '!=', 'EKMA4483')->first();
        $terms = tempnam(sys_get_temp_dir(), 'syarat');
        file_put_contents($terms, "# Syarat\n\nIsi lengkap.");
        config(['kontributor.terms_file' => $terms]);
        Storage::fake('local');
    }

    private function admin(): User
    {
        return tap(User::factory()->create())->forceFill(['role' => 'admin'])->save() ? User::latest('id')->first() : null;
    }

    private function applyAs(User $u, array $courseIds): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($u)->post('/kontribusi', ['course_ids' => $courseIds] + array_fill_keys(array_map(fn ($k) => "s_$k", array_keys(\App\Http\Controllers\ContributorController::STATEMENTS)), '1'));
    }

    private function zip(string $version, string $extra = ''): string
    {
        $p = tempnam(sys_get_temp_dir(), 'ext').'.zip';
        $z = new ZipArchive;
        $z->open($p, ZipArchive::CREATE);
        $z->addFromString('manifest.json', json_encode(['manifest_version' => 3, 'name' => 'UT Modul Loader', 'version' => $version]));
        $z->addFromString('popup.js', "console.log('ok');\n".$extra);
        $z->close();

        return $p;
    }

    private function release(string $version, string $status = 'latest'): ExtensionRelease
    {
        $path = "extensions/$version.zip";
        Storage::disk('local')->put($path, file_get_contents($this->zip($version)));

        return ExtensionRelease::create(['version' => $version, 'file_path' => $path, 'sha256' => str_repeat('a', 64), 'size' => 1000, 'status' => $status, 'released_at' => now()]);
    }

    public function test_pendaftaran_tertutup_selama_syarat_belum_diisi(): void
    {
        $t = tempnam(sys_get_temp_dir(), 'syarat');
        file_put_contents($t, "## Hak\n[[PERLU DIISI pemilik produk]]");
        config(['kontributor.terms_file' => $t]);
        $m = User::factory()->create();
        $this->actingAs($m)->get('/kontribusi')->assertOk()->assertSee('belum dibuka')->assertDontSee('Ajukan permohonan');
        $this->applyAs($m, [$this->ekma->id])->assertSessionHasErrors('course_ids');
        $this->assertSame(0, ContributorApplication::count());
    }

    public function test_alur_daftar_setujui_lalu_akses_ekstensi_dan_unduh(): void
    {
        $m = User::factory()->create();
        $this->actingAs($m)->get('/kontribusi')->assertOk()->assertSee('Ajukan permohonan')->assertSee('Isi lengkap.', false);

        // pernyataan wajib
        $this->actingAs($m)->post('/kontribusi', ['course_ids' => [$this->ekma->id]])->assertSessionHasErrors();
        $this->applyAs($m, [$this->ekma->id])->assertRedirect('/kontribusi');
        $this->applyAs($m, [$this->ekma->id])->assertSessionHasErrors('course_ids'); // masih ditinjau
        $this->actingAs($m)->get('/kontribusi')->assertSee('sedang ditinjau');
        $this->assertTrue(Contributor::hasAcceptedTerms($m));

        // mahasiswa biasa: tidak ada akses ekstensi
        $this->release('0.2.0');
        $this->actingAs($m)->get('/kontribusi/ekstensi')->assertRedirect('/kontribusi');
        $this->actingAs($m)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertForbidden();

        // admin menyetujui (hanya EKMA4483)
        $admin = $this->admin();
        Livewire::actingAs($admin)->test(ListContributorApplications::class)
            ->callTableAction('approve', ContributorApplication::first(), ['course_ids' => [$this->ekma->id]])->assertHasNoTableActionErrors();
        $m->refresh();
        $this->assertSame('penyusun', $m->role);
        $this->assertTrue($m->canContributeTo($this->ekma->id));
        $this->assertFalse($m->canContributeTo($this->other->id));

        $this->actingAs($m)->get('/kontribusi/ekstensi')->assertOk()->assertSee('Versi 0.2.0')->assertSee('Panduan kontributor');
        $this->actingAs($m)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertOk()->assertHeader('content-disposition', 'attachment; filename=ut-modul-loader-0.2.0.zip');
        $this->assertDatabaseHas('extension_downloads', ['user_id' => $m->id]);
    }

    public function test_syarat_versi_baru_wajib_disetujui_sebelum_unduh(): void
    {
        $k = tap(User::factory()->create())->forceFill(['role' => 'penyusun'])->save() ? User::latest('id')->first() : null;
        $this->release('0.2.0');
        $this->actingAs($k)->get('/kontribusi/ekstensi')->assertSee('Setujui syarat kontribusi dulu');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertRedirect('/kontribusi/ekstensi');
        $this->assertSame(0, DB::table('extension_downloads')->count());
        $this->actingAs($k)->post('/kontribusi/syarat', ['agree' => '1'])->assertRedirect('/kontribusi/ekstensi');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertOk();
        config(['kontributor.terms_version' => '2099-01-01']);
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertRedirect('/kontribusi/ekstensi');
    }

    public function test_rilis_ditarik_tidak_bisa_diunduh_dan_hanya_satu_terbaru(): void
    {
        $k = tap(User::factory()->create())->forceFill(['role' => 'penyusun'])->save() ? User::latest('id')->first() : null;
        Contributor::acceptTerms($k);
        $old = $this->release('0.1.0');
        $new = $this->release('0.2.0');
        $this->assertSame('available', $old->fresh()->status);
        $old->update(['status' => 'revoked']);
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.1.0')->assertStatus(410);
        $this->actingAs($k)->get('/kontribusi/ekstensi')->assertSee('ditarik, jangan dipakai');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/9.9.9')->assertNotFound();
    }

    public function test_admin_unggah_rilis_diperiksa_versi_dan_pola_kredensial(): void
    {
        $admin = $this->admin();
        $up = fn (string $path) => UploadedFile::fake()->createWithContent('ext.zip', file_get_contents($path));

        Livewire::actingAs($admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($this->zip('0.2.0')), 'status' => 'latest'])->call('create');
        $this->assertSame(0, ExtensionRelease::count());

        Livewire::actingAs($admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($this->zip('0.3.0', 'const API_KEY="x";')), 'status' => 'latest'])->call('create');
        $this->assertSame(0, ExtensionRelease::count());

        $zip = $this->zip('0.3.0');
        Livewire::actingAs($admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($zip), 'status' => 'latest', 'changelog' => 'Perbaikan'])->call('create')->assertHasNoFormErrors();
        $r = ExtensionRelease::first();
        $this->assertSame(hash_file('sha256', $zip), $r->sha256);
        $this->assertSame('latest', $r->status);
        $this->assertStringStartsWith('extensions/', $r->file_path);
    }

    public function test_paket_ekstensi_di_repo_lolos_pemeriksaan(): void
    {
        $src = base_path('../ut-modul-loader');
        if (! is_dir($src)) {
            $src = '/ut-modul-loader';
        }
        if (! is_dir($src)) {
            $this->markTestSkipped('sumber ekstensi tidak terpasang di kontainer');
        }
        $manifest = json_decode(file_get_contents("$src/manifest.json"), true);
        $p = tempnam(sys_get_temp_dir(), 'ext').'.zip';
        $z = new ZipArchive;
        $z->open($p, ZipArchive::CREATE);
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS)) as $f) {
            $z->addFile($f->getPathname(), substr($f->getPathname(), strlen($src) + 1));
        }
        $z->close();
        $this->assertSame([], Contributor::inspectZip($p, $manifest['version']));
    }

    public function test_kontributor_hanya_bisa_menyusun_soal_mk_yang_disetujui(): void
    {
        $k = tap(User::factory()->create())->forceFill(['role' => 'penyusun'])->save() ? User::latest('id')->first() : null;
        $k->contributorCourses()->attach($this->ekma);

        // daftar soal hanya MK yang disetujui
        $this->actingAs($k);
        $visible = \App\Filament\Resources\Questions\QuestionResource::getEloquentQuery()->pluck('course_id')->unique()->values()->all();
        $this->assertSame([$this->ekma->id], $visible);
        Livewire::actingAs($k)->test(CreateQuestion::class)->assertFormFieldExists('course_id')
            ->fillForm(['course_id' => $this->other->id])->call('create')->assertHasFormErrors(['course_id']);

        // impor ke MK lain ditolak
        $bank = ['code' => $this->other->code, 'name' => $this->other->name, 'questions' => [['id' => 'X-1', 'type' => 'single', 'mod' => 1, 'kb' => 1, 'q' => 'a', 'opts' => ['a', 'b'], 'ans' => 0]]];
        Livewire::actingAs($k)->test(ListQuestions::class)
            ->callAction('import', ['file' => UploadedFile::fake()->createWithContent('b.json', json_encode($bank))]);
        $this->assertNull(Question::where('ext_id', 'X-1')->first());

        // jalur mana pun (model) juga dijaga
        $this->actingAs($k);
        $this->expectException(AuthorizationException::class);
        Question::create(['course_id' => $this->other->id, 'ext_id' => 'X-2', 'type' => 'single', 'mod' => 1, 'kb' => 1, 'topic' => 't', 'diff' => 1, 'status' => 'draft', 'body' => ['q' => 'a']]);
    }

    public function test_cabut_kontributor_menutup_akses_tanpa_menghapus_soal_terbit(): void
    {
        $k = tap(User::factory()->create())->forceFill(['role' => 'penyusun'])->save() ? User::latest('id')->first() : null;
        $k->contributorCourses()->attach($this->ekma);
        Contributor::acceptTerms($k);
        $this->release('0.2.0');
        $q = Question::where('course_id', $this->ekma->id)->first();
        $q->forceFill(['author_id' => $k->id])->saveQuietly();

        Livewire::actingAs($this->admin())->test(ListUsers::class)->callTableAction('revokeContributor', $k);
        $k->refresh();
        $this->assertSame('mahasiswa', $k->role);
        $this->assertSame(0, $k->contributorCourses()->count());
        $this->actingAs($k)->get('/kontribusi/ekstensi')->assertRedirect('/kontribusi');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertForbidden();
        $this->actingAs($k)->get('/admin')->assertForbidden();
        $this->assertSame(Question::PUBLISHED, $q->fresh()->status);
        $this->assertSame($k->id, $q->fresh()->author_id);
    }

    public function test_soal_ditarik_keluar_dari_simulator_dan_terkunci_untuk_kontributor(): void
    {
        $k = tap(User::factory()->create())->forceFill(['role' => 'penyusun'])->save() ? User::latest('id')->first() : null;
        $k->contributorCourses()->attach($this->ekma);
        $q = Question::where('course_id', $this->ekma->id)->where('type', 'single')->first();
        Livewire::actingAs($this->admin())->test(ListQuestions::class)
            ->callTableAction('withdraw', $q, ['note' => 'Kunci salah']);
        $this->assertSame(Question::WITHDRAWN, $q->fresh()->status);
        $this->assertNotContains($q->ext_id, collect($this->ekma->fresh()->toBank()['questions'])->pluck('id'));
        $this->assertFalse($k->can('update', $q->fresh()));
    }
}

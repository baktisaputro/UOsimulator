<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Pages\Supply;
use App\Filament\Resources\ContributorApplications\Pages\ListContributorApplications;
use App\Filament\Resources\ContributorApplications\Pages\ViewContributorApplication;
use App\Filament\Resources\ExtensionReleases\Pages\CreateExtensionRelease;
use App\Filament\Resources\Questions\Pages\CreateQuestion;
use App\Filament\Resources\Questions\Pages\ListQuestions;
use App\Filament\Resources\Questions\QuestionResource;
use App\Filament\Resources\ScopeRequests\Pages\ListScopeRequests;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\ContributorApplication;
use App\Models\ContributorScopeRequest;
use App\Models\Course;
use App\Models\CourseRequest;
use App\Models\ExtensionRelease;
use App\Models\Program;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use App\Notifications\UserNotice;
use App\Support\Contributor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;
use ZipArchive;

/** PRD §4.5: registrasi, permohonan kontributor, keputusan admin, retensi kontak, penghubung permintaan, ekstensi. */
class ContributorTest extends TestCase
{
    use RefreshDatabase;

    private Course $ekma;

    private Course $other;

    private Program $adbi;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        $this->ekma = Course::where('code', 'EKMA4483')->first();
        $this->other = Course::where('code', '!=', 'EKMA4483')->first();
        $this->adbi = Program::where('code', 'ADBI')->first();
        $agreement = tempnam(sys_get_temp_dir(), 'perjanjian');
        file_put_contents($agreement, "# Perjanjian\n\nBukan bocoran soal. Isi lengkap.");
        config(['kontributor.agreement_file' => $agreement]);
        Storage::fake('local');
        $this->admin = $this->user('admin');
    }

    private function user(string $role = 'mahasiswa', array $attrs = []): User
    {
        return tap(User::factory()->create($attrs), fn ($u) => $u->forceFill(['role' => $role])->save());
    }

    private function contributor(array $courses = []): User
    {
        $k = $this->user('penyusun');
        $k->contributorCourses()->attach($courses ?: [$this->ekma->id]);
        Contributor::acceptAgreement($k);

        return $k;
    }

    private function form(User $u, array $over = []): array
    {
        return array_merge([
            'full_name' => 'Rina Ayu Lestari', 'program' => (string) $this->adbi->id, 'semester' => '5',
            'contact_email' => strtoupper($u->email), 'whatsapp' => '0812-3456-7890', 'course_ids' => [$this->ekma->id],
            'accept_tos' => '1', 'accept_agreement' => '1',
        ], $over);
    }

    private function apply(User $u, array $over = [])
    {
        return $this->actingAs($u)->post('/kontribusi', $this->form($u, $over));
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

    // ---- Registrasi ----

    public function test_registrasi_wajib_setuju_sk_dan_versinya_tercatat(): void
    {
        $base = ['name' => 'Baru', 'email' => 'baru@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];
        $this->post('/daftar', $base)->assertSessionHasErrors('accept_tos');
        $this->assertNull(User::where('email', 'baru@contoh.id')->first());
        $this->post('/daftar', $base + ['accept_tos' => '1'])->assertRedirect('/profil');
        $u = User::where('email', 'baru@contoh.id')->first();
        $this->assertSame(config('kontributor.tos_version'), $u->terms_accepted_version);
        $this->assertNotNull($u->terms_accepted_at);
        $this->get('/syarat')->assertOk()->assertSee('bukan layanan resmi UT', false);
    }

    public function test_verifikasi_email_bila_diaktifkan(): void
    {
        config(['kontributor.verify_email' => true]);
        Notification::fake();
        $this->post('/daftar', ['name' => 'V', 'email' => 'v@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'accept_tos' => '1']);
        $u = User::where('email', 'v@contoh.id')->first();
        Notification::assertSentTo($u, VerifyEmail::class);
        $this->actingAs($u)->get('/kontribusi')->assertSee('Verifikasi email Anda dulu')->assertDontSee('Ajukan permohonan');
        $this->apply($u)->assertSessionHasErrors('contact_email');
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $u->id, 'hash' => sha1($u->email)]);
        $this->actingAs($u)->get($url)->assertRedirect('/kontribusi');
        $this->assertTrue($u->fresh()->hasVerifiedEmail());
        $this->apply($u->fresh())->assertRedirect('/kontribusi');
    }

    // ---- Formulir ----

    public function test_formulir_tertutup_selama_perjanjian_belum_diisi(): void
    {
        $t = tempnam(sys_get_temp_dir(), 'p');
        file_put_contents($t, "## Hak\n[[PERLU DIISI pemilik produk]]");
        config(['kontributor.agreement_file' => $t]);
        $m = $this->user();
        $this->actingAs($m)->get('/kontribusi')->assertOk()->assertSee('belum dibuka')->assertDontSee('Ajukan permohonan');
        $this->apply($m)->assertSessionHasErrors();
        $this->assertSame(0, ContributorApplication::count());
    }

    public function test_formulir_validasi_isian_wajib_email_dan_whatsapp(): void
    {
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);
        $m = $this->user('mahasiswa', ['program_id' => $this->adbi->id, 'semester' => 3, 'name' => "Rina O'Keefe"]);
        $page = $this->actingAs($m)->get('/kontribusi')->assertOk()->assertSee('Ajukan permohonan')->assertSee('Bukan bocoran soal')
            ->assertSee('value="'.e($m->name).'"', false)->assertSee('Semester 3</option>', false);
        $this->assertStringNotContainsStringIgnoringCase('nim"', $page->getContent());

        $this->apply($m, ['full_name' => '', 'semester' => '', 'program' => ''])->assertSessionHasErrors(['full_name', 'semester', 'program']);
        $this->apply($m, ['contact_email' => 'lain@contoh.id'])->assertSessionHasErrors('contact_email');
        $this->apply($m, ['whatsapp' => '12345'])->assertSessionHasErrors('whatsapp');
        $this->apply($m, ['accept_agreement' => null])->assertSessionHasErrors('accept_agreement');
        $this->apply($m, ['accept_tos' => null])->assertSessionHasErrors('accept_tos');
        $this->apply($m, ['program' => 'lainnya'])->assertSessionHasErrors('program_other');
        $this->assertSame(0, ContributorApplication::count());

        // MK & WhatsApp opsional; prodi "Lainnya" dengan isian bebas
        $this->apply($m, ['program' => 'lainnya', 'program_other' => 'Teknologi Pangan', 'whatsapp' => '', 'course_ids' => []])->assertSessionHasNoErrors()->assertRedirect('/kontribusi');
        $a = ContributorApplication::sole();
        $this->assertSame([null, 'Teknologi Pangan', null, false], [$a->program_id, $a->program_other, $a->whatsapp, $a->allow_recontact]);
        $this->assertSame($m->email, $a->contact_email);
        $this->assertSame(config('kontributor.agreement_version'), $a->agreement_version);
    }

    public function test_satu_permohonan_menunggu_dan_admin_diberi_tahu(): void
    {
        $m = $this->user();
        $this->apply($m, ['allow_recontact' => '1'])->assertRedirect('/kontribusi');
        $a = ContributorApplication::sole();
        $this->assertSame(['+6281234567890', true, 'pending'], [$a->whatsapp, $a->allow_recontact, $a->status]);
        $this->assertNotNull($a->recontact_consented_at);
        $this->apply($m)->assertSessionHasErrors();
        $this->assertSame(1, ContributorApplication::count());
        $this->actingAs($m)->get('/kontribusi')->assertSee('menunggu keputusan admin');

        // lonceng Filament untuk admin + badge + widget dasbor
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->assertSame('1', \App\Filament\Resources\ContributorApplications\ContributorApplicationResource::getNavigationBadge());
        $this->assertTrue($this->actingAs($this->admin) && \App\Filament\Widgets\PendingContributors::canView());
        // detail permohonan menampilkan semua isian (WA hanya untuk admin)
        Livewire::actingAs($this->admin)->test(ViewContributorApplication::class, ['record' => $a->id])
            ->assertSee('Rina Ayu Lestari')->assertSee('+6281234567890')->assertSee('EKMA4483');
        $this->actingAs($m)->get('/kontribusi')->assertDontSee('+6281234567890');
    }

    // ---- Keputusan admin ----

    public function test_setujui_dengan_cakupan_lalu_akses_ekstensi_dan_unduh(): void
    {
        $m = $this->user();
        $this->apply($m);
        $this->release('0.2.0');
        $this->actingAs($m)->get('/kontribusi/ekstensi')->assertRedirect('/kontribusi');
        $this->actingAs($m)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertForbidden();

        Livewire::actingAs($this->admin)->test(ViewContributorApplication::class, ['record' => ContributorApplication::first()->id])
            ->callAction('approve', ['course_ids' => [$this->ekma->id]])->assertHasNoActionErrors();
        $m->refresh();
        $this->assertSame('penyusun', $m->role);
        $this->assertSame('approved', ContributorApplication::first()->status);
        $this->assertTrue($m->canContributeTo($this->ekma->id));
        $this->assertFalse($m->canContributeTo($this->other->id));
        $this->assertTrue(QuestionAudit::where('action', 'kontributor')->where('note', 'like', 'Disetujui%')->exists());
        $this->assertSame(1, $m->unreadNotifications()->where('type', UserNotice::class)->count());

        $this->actingAs($m)->get('/kontribusi/ekstensi')->assertOk()->assertSee('Versi 0.2.0')->assertSee('Panduan kontributor');
        $this->actingAs($m)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertOk()->assertHeader('content-disposition', 'attachment; filename=ut-modul-loader-0.2.0.zip');
        $this->assertDatabaseHas('extension_downloads', ['user_id' => $m->id]);
    }

    public function test_tolak_wajib_catatan_dan_boleh_ajukan_ulang_dengan_isian_terisi(): void
    {
        $m = $this->user();
        $this->apply($m);
        $a = ContributorApplication::first();
        Livewire::actingAs($this->admin)->test(ListContributorApplications::class)
            ->callTableAction('reject', $a, ['note' => ''])->assertHasTableActionErrors(['note']);
        Livewire::actingAs($this->admin)->test(ListContributorApplications::class)
            ->callTableAction('reject', $a, ['note' => 'Sitasi contoh belum ada.']);
        $this->assertSame(['rejected', 'mahasiswa'], [$a->fresh()->status, $m->fresh()->role]);
        $this->actingAs($m)->get('/kontribusi')->assertSee('Sitasi contoh belum ada.')->assertSee('value="Rina Ayu Lestari"', false)->assertSee('Ajukan permohonan');
        $this->apply($m)->assertRedirect('/kontribusi');
        $this->assertSame(2, ContributorApplication::count());
    }

    public function test_daftar_tunggu_undangan_hanya_untuk_yang_mengizinkan(): void
    {
        $yes = $this->user();
        $no = $this->user();
        $this->apply($yes, ['allow_recontact' => '1']);
        $this->apply($no);
        [$a, $b] = [ContributorApplication::where('user_id', $yes->id)->first(), ContributorApplication::where('user_id', $no->id)->first()];
        foreach ([$a, $b] as $x) {
            Livewire::actingAs($this->admin)->test(ListContributorApplications::class)->callTableAction('waitlist', $x, ['note' => 'MK tercukupi']);
        }
        $this->assertSame('waitlisted', $a->fresh()->status);
        $this->actingAs($yes)->get('/kontribusi')->assertSee('daftar tunggu')->assertDontSee('Ajukan permohonan');

        // filter daftar tunggu per MK
        Livewire::actingAs($this->admin)->test(ListContributorApplications::class)
            ->filterTable('status', 'waitlisted')->filterTable('course', $this->ekma->id)->assertCanSeeTableRecords([$a, $b]);

        Livewire::actingAs($this->admin)->test(ViewContributorApplication::class, ['record' => $b->id])->assertActionDisabled('invite');
        Notification::fake();
        Livewire::actingAs($this->admin)->test(ViewContributorApplication::class, ['record' => $a->id])
            ->callAction('invite', ['message' => 'Kami butuh kontributor EKMA4483.'])->assertHasNoActionErrors();
        Notification::assertSentTo($yes, UserNotice::class, fn ($n) => $n->mail === true);
        // daftar tunggu bisa langsung disetujui
        Livewire::actingAs($this->admin)->test(ViewContributorApplication::class, ['record' => $a->id])
            ->callAction('approve', ['course_ids' => [$this->ekma->id]]);
        $this->assertSame('penyusun', $yes->fresh()->role);
    }

    public function test_cabut_kontributor_menutup_akses_tanpa_menghapus_soal_terbit(): void
    {
        $m = $this->user();
        $this->apply($m);
        Contributor::approve(ContributorApplication::first(), [$this->ekma->id], $this->admin);
        $this->release('0.2.0');
        $q = Question::where('course_id', $this->ekma->id)->first();
        $q->forceFill(['author_id' => $m->id])->saveQuietly();

        Livewire::actingAs($this->admin)->test(ListUsers::class)->callTableAction('revokeContributor', $m->fresh());
        $m->refresh();
        $this->assertSame('mahasiswa', $m->role);
        $this->assertSame('revoked', ContributorApplication::first()->status);
        $this->assertSame(0, $m->contributorCourses()->count());
        $this->actingAs($m)->get('/kontribusi/ekstensi')->assertRedirect('/kontribusi');
        $this->actingAs($m)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertForbidden();
        $this->actingAs($m)->get('/admin')->assertForbidden();
        $this->assertSame([Question::PUBLISHED, $m->id], [$q->fresh()->status, $q->fresh()->author_id]);
    }

    // ---- Kontak & retensi ----

    public function test_retensi_kontak_dan_cabut_izin(): void
    {
        [$keep, $old, $consent, $expired, $pending] = [$this->user(), $this->user(), $this->user(), $this->user(), $this->user()];
        foreach ([$keep, $old, $consent, $expired, $pending] as $u) {
            $this->apply($u, ['allow_recontact' => in_array($u, [$consent, $expired], true) ? '1' : null]);
        }
        $app = fn (User $u) => ContributorApplication::where('user_id', $u->id)->first();
        foreach ([$keep, $old, $consent, $expired] as $u) {
            Contributor::reject($app($u), $this->admin, 'x');
        }
        $app($old)->forceFill(['reviewed_at' => now()->subDays(91)])->save();
        $app($consent)->forceFill(['reviewed_at' => now()->subDays(200)])->save();
        $app($expired)->forceFill(['reviewed_at' => now()->subYears(2), 'recontact_consented_at' => now()->subMonths(13)])->save();
        $app($pending)->forceFill(['created_at' => now()->subYear()])->save();

        $this->artisan('uo:hapus-kontak')->expectsOutputToContain('2 permohonan')->assertSuccessful();
        $this->assertNull($app($old)->contact_email);
        $this->assertNull($app($old)->whatsapp);
        $this->assertNotNull($app($old)->contact_purged_at);
        $this->assertSame('Rina Ayu Lestari', $app($old)->full_name); // catatan lain tetap
        $this->assertNull($app($expired)->contact_email);
        $this->assertFalse($app($expired)->allow_recontact);
        $this->assertNotNull($app($keep)->contact_email);    // belum lewat 90 hari
        $this->assertNotNull($app($consent)->contact_email); // izin masih berlaku
        $this->assertNotNull($app($pending)->contact_email); // masih menunggu
        $this->assertTrue(QuestionAudit::where('note', 'like', 'Retensi%')->exists());

        // pemohon mencabut izin: kontak langsung dihapus
        $this->actingAs($consent)->get('/kontribusi')->assertSee('Cabut izin');
        $this->actingAs($consent)->post('/kontribusi/izin')->assertRedirect('/kontribusi');
        $this->assertNull($app($consent)->contact_email);
        $this->assertFalse($app($consent)->allow_recontact);
    }

    // ---- Penghubung permintaan → kontributor ----

    public function test_papan_peluang_hanya_angka_agregat_di_atas_ambang(): void
    {
        config(['kontributor.opportunity_threshold' => 3]);
        $empty = Course::create(['code' => 'XXXX9999', 'name' => 'MK Kosong', 'exam_n' => 50, 'exam_minutes' => 60, 'is_active' => true]);
        $empty->programs()->attach($this->adbi);
        $reqs = collect(range(1, 2))->map(fn () => $this->user('mahasiswa', ['program_id' => $this->adbi->id]));
        foreach ($reqs as $r) {
            CourseRequest::record($r, $this->adbi, $empty);
        }
        $viewer = $this->user();
        $this->actingAs($viewer)->get('/kontribusi')->assertSee('MK Kosong')->assertDontSee('mahasiswa menunggu')->assertDontSee($reqs[0]->email);
        CourseRequest::record($this->user('mahasiswa', ['program_id' => $this->adbi->id]), $this->adbi, $empty);
        $this->actingAs($viewer)->get('/kontribusi')->assertSee('3 mahasiswa menunggu')->assertDontSee($reqs[0]->email)
            ->assertSee('/kontribusi?mk='.$empty->id, false);
        // ajakan dari keadaan kosong & isian terisi otomatis
        $this->actingAs($viewer)->get('/kontribusi?prodi='.$this->adbi->id.'&mk='.$empty->id)
            ->assertSee('value="'.$empty->id.'" checked', false)->assertSee('value="'.$this->adbi->id.'" selected', false);
        $this->actingAs($reqs[0])->get('/mata-kuliah')->assertSee('Bantu susun soalnya');

        // laporan Permintaan vs Pasokan menandai kesenjangan
        $row = \App\Support\Opportunities::supply()->firstWhere('course.id', $empty->id);
        $this->assertSame([3, 0, true], [$row->requests, $row->contributors, $row->gap]);
        $this->actingAs($this->admin)->get('/admin/permintaan-pasokan')->assertOk()->assertSee('XXXX9999')->assertSee('Kesenjangan');
        $this->actingAs($viewer)->get('/admin/permintaan-pasokan')->assertForbidden();
    }

    public function test_kontributor_minta_tambahan_cakupan(): void
    {
        $k = $this->contributor([$this->ekma->id]);
        $this->actingAs($k)->post('/kontribusi/cakupan', ['course_id' => $this->other->id])->assertRedirect();
        $this->actingAs($k)->post('/kontribusi/cakupan', ['course_id' => $this->other->id]);
        $r = ContributorScopeRequest::sole();
        $this->assertFalse($k->canContributeTo($this->other->id));
        $this->assertSame(1, $this->admin->notifications()->count());
        $this->actingAs($this->user())->post('/kontribusi/cakupan', ['course_id' => $this->other->id])->assertForbidden();

        Livewire::actingAs($this->admin)->test(ListScopeRequests::class)->callTableAction('approve', $r);
        $this->assertTrue($k->fresh()->canContributeTo($this->other->id));
        $this->assertSame('approved', $r->fresh()->status);
    }

    public function test_peminta_diberi_tahu_saat_bank_soal_tersedia(): void
    {
        $empty = Course::create(['code' => 'YYYY1111', 'name' => 'MK Baru', 'exam_n' => 50, 'exam_minutes' => 60, 'is_active' => true]);
        $empty->modules()->create(['number' => 1, 'title' => 'Modul satu']);
        $empty->programs()->attach($this->adbi);
        $m = $this->user('mahasiswa', ['program_id' => $this->adbi->id]);
        CourseRequest::record($m, $this->adbi, $empty);
        CourseRequest::record($m, $this->adbi);
        $this->actingAs($this->admin);
        $q = Question::create(['course_id' => $empty->id, 'ext_id' => 'Y-1', 'type' => 'single', 'mod' => 1, 'kb' => 1, 'topic' => 't', 'diff' => 1,
            'status' => 'review', 'body' => ['q' => 'Soal', 'opts' => ['a', 'b', 'c', 'd'], 'ans' => 0, 'exp' => 'x'], 'src' => 'M1']);
        $this->assertSame([], $q->issues ?? []);
        $q->update(['status' => Question::PUBLISHED]);
        $q2 = $q->replicate();
        $q2->fill(['ext_id' => 'Y-2'])->save();
        $q2->update(['status' => Question::DRAFT]);
        $q2->update(['status' => Question::PUBLISHED]);
        $this->assertSame(1, $m->unreadNotifications()->count()); // sekali saja walau dua permintaan & dua soal
        $this->assertSame(0, CourseRequest::whereNull('notified_at')->count());

        $boot = $this->actingAs($m)->getJson('/api/bootstrap')->assertOk()->json('notices');
        $this->assertSame('Bank soal YYYY1111 sudah tersedia', $boot[0]['title']);
        $this->actingAs($m)->postJson('/pemberitahuan/'.$boot[0]['id'].'/baca')->assertNoContent();
        $this->assertSame([], $this->actingAs($m)->getJson('/api/bootstrap')->json('notices'));
    }

    // ---- Perjanjian berversi & ekstensi ----

    public function test_perjanjian_versi_baru_wajib_sebelum_unduh_dan_mengajukan_soal(): void
    {
        $k = $this->contributor();
        $this->release('0.2.0');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertOk();
        $this->assertTrue($k->can('create', Question::class));

        config(['kontributor.agreement_version' => '2099-01-01']);
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertRedirect('/kontribusi/ekstensi');
        $this->actingAs($k)->get('/kontribusi')->assertSee('Perjanjian Kontributor diperbarui');
        $this->assertFalse($k->fresh()->can('create', Question::class));
        $draft = Question::where('course_id', $this->ekma->id)->first();
        $draft->forceFill(['status' => 'draft', 'author_id' => $k->id])->saveQuietly();
        Livewire::actingAs($k)->test(ListQuestions::class)->assertTableActionDisabled('submit', $draft);

        $this->actingAs($k)->post('/kontribusi/perjanjian', ['agree' => '1', 'back' => 'kontribusi'])->assertRedirect('/kontribusi');
        $this->assertTrue($k->fresh()->can('create', Question::class));
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.2.0')->assertOk();
    }

    public function test_rilis_ditarik_tidak_bisa_diunduh_dan_hanya_satu_terbaru(): void
    {
        $k = $this->contributor();
        $old = $this->release('0.1.0');
        $this->release('0.2.0');
        $this->assertSame('available', $old->fresh()->status);
        $old->update(['status' => 'revoked']);
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/0.1.0')->assertStatus(410);
        $this->actingAs($k)->get('/kontribusi/ekstensi')->assertSee('ditarik, jangan dipakai');
        $this->actingAs($k)->get('/kontribusi/ekstensi/unduh/9.9.9')->assertNotFound();
    }

    public function test_admin_unggah_rilis_diperiksa_versi_dan_pola_kredensial(): void
    {
        $up = fn (string $path) => UploadedFile::fake()->createWithContent('ext.zip', file_get_contents($path));
        Livewire::actingAs($this->admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($this->zip('0.2.0')), 'status' => 'latest'])->call('create');
        Livewire::actingAs($this->admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($this->zip('0.3.0', 'const API_KEY="x";')), 'status' => 'latest'])->call('create');
        $this->assertSame(0, ExtensionRelease::count());
        $zip = $this->zip('0.3.0');
        Livewire::actingAs($this->admin)->test(CreateExtensionRelease::class)
            ->fillForm(['version' => '0.3.0', 'file_path' => $up($zip), 'status' => 'latest', 'changelog' => 'Perbaikan'])->call('create')->assertHasNoFormErrors();
        $r = ExtensionRelease::sole();
        $this->assertSame([hash_file('sha256', $zip), 'latest'], [$r->sha256, $r->status]);
    }

    public function test_paket_ekstensi_di_repo_lolos_pemeriksaan(): void
    {
        $src = collect([base_path('../ut-modul-loader'), '/ut-modul-loader'])->first(fn ($p) => is_dir($p));
        if (! $src) {
            $this->markTestSkipped('sumber ekstensi tidak terpasang');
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
        $k = $this->contributor([$this->ekma->id]);
        $this->actingAs($k);
        $this->assertSame([$this->ekma->id], QuestionResource::getEloquentQuery()->pluck('course_id')->unique()->values()->all());
        Livewire::actingAs($k)->test(CreateQuestion::class)->fillForm(['course_id' => $this->other->id])->call('create')->assertHasFormErrors(['course_id']);
        $bank = ['code' => $this->other->code, 'name' => $this->other->name, 'questions' => [['id' => 'X-1', 'type' => 'single', 'mod' => 1, 'kb' => 1, 'q' => 'a', 'opts' => ['a', 'b'], 'ans' => 0]]];
        Livewire::actingAs($k)->test(ListQuestions::class)->callAction('import', ['file' => UploadedFile::fake()->createWithContent('b.json', json_encode($bank))]);
        $this->assertNull(Question::where('ext_id', 'X-1')->first());
        $this->actingAs($k);
        $this->expectException(AuthorizationException::class);
        Question::create(['course_id' => $this->other->id, 'ext_id' => 'X-2', 'type' => 'single', 'mod' => 1, 'kb' => 1, 'topic' => 't', 'diff' => 1, 'status' => 'draft', 'body' => ['q' => 'a']]);
    }

    public function test_soal_ditarik_keluar_dari_simulator_dan_terkunci_untuk_kontributor(): void
    {
        $k = $this->contributor();
        $q = Question::where('course_id', $this->ekma->id)->where('type', 'single')->first();
        Livewire::actingAs($this->admin)->test(ListQuestions::class)->callTableAction('withdraw', $q, ['note' => 'Kunci salah']);
        $this->assertSame(Question::WITHDRAWN, $q->fresh()->status);
        $this->assertNotContains($q->ext_id, collect($this->ekma->fresh()->toBank()['questions'])->pluck('id'));
        $this->assertFalse($k->can('update', $q->fresh()));
    }

    public function test_rilis_ekstensi_otomatis_saat_deploy_idempoten(): void
    {
        $zip = function (string $v, string $extra = '') {
            $p = $this->zip($v, $extra);
            $z = new ZipArchive;
            $z->open($p);
            $z->addFromString('CHANGELOG.md', "# Changelog\n\n## $v\n\n- Perubahan $v\n\n## 0.0.1\n\n- lama\n");
            $z->close();

            return $p;
        };
        $this->artisan('uo:rilis-ekstensi', ['zip' => $zip('0.2.0')])->expectsOutputToContain('diterbitkan')->assertSuccessful();
        $this->artisan('uo:rilis-ekstensi', ['zip' => $zip('0.2.0')])->expectsOutputToContain('sudah terdaftar')->assertSuccessful();
        $r = ExtensionRelease::sole();
        $this->assertSame(['latest', '- Perubahan 0.2.0'], [$r->status, $r->changelog]);
        Storage::disk('local')->assertExists($r->file_path);

        $this->artisan('uo:rilis-ekstensi', ['zip' => $zip('0.3.0', 'const API_KEY="x";')])->assertFailed();
        $this->artisan('uo:rilis-ekstensi', ['zip' => $zip('0.3.0')])->assertSuccessful();
        $this->assertSame(['0.2.0' => 'available', '0.3.0' => 'latest'], ExtensionRelease::orderBy('version')->pluck('status', 'version')->all());
        $this->artisan('uo:rilis-ekstensi', ['zip' => '/tidak/ada.zip'])->assertSuccessful();
    }
}

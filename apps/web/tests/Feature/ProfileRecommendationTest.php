<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\CourseRequests\Pages\ListCourseRequests;
use App\Filament\Resources\Programs\Pages\EditProgram;
use App\Filament\Resources\Programs\RelationManagers\CoursesRelationManager;
use App\Models\Course;
use App\Models\CourseRequest;
use App\Models\Program;
use App\Models\User;
use App\Support\Recommender;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileRecommendationTest extends TestCase
{
    use RefreshDatabase;

    private Program $adbi;

    private Program $manj;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        $this->adbi = Program::where('code', 'ADBI')->first();
        $this->manj = Program::where('code', 'MANJ')->first();
        // seperti migrasi di produksi: 6 MK = ADBI semester 5
        foreach (Course::all() as $c) {
            $c->programs()->attach($this->adbi, ['suggested_semester' => 5]);
        }
    }

    private function course(string $code, array $programs = []): Course
    {
        $c = Course::create(['code' => $code, 'name' => "MK $code", 'exam_n' => 10, 'exam_minutes' => 30]);
        foreach ($programs as [$p, $sem, $general]) {
            $c->programs()->attach($p, ['suggested_semester' => $sem, 'is_general' => $general]);
        }

        return $c;
    }

    private function codes(User $u): array
    {
        return Recommender::for($u->fresh())->map(fn ($x) => $x['course']->code.':'.$x['group'])->all();
    }

    public function test_urutan_lima_tingkat_dengan_semester(): void
    {
        $s4 = $this->course('ZZ4', [[$this->adbi, 4, false]]);
        $s7 = $this->course('ZZ7', [[$this->adbi, 7, false]]);
        $this->course('MKWI1', [[$this->manj, null, true]]);
        $this->course('LAIN1', [[$this->manj, 3, false]]);
        $u = User::factory()->create();
        $u->forceFill(['program_id' => $this->adbi->id, 'semester' => 5])->save();
        $u->courses()->attach($s7); // sedang diambil walau semester jauh

        $list = $this->codes($u);
        $this->assertSame('ZZ7:taking', $list[0]);
        $this->assertSame(['semester'], array_values(array_unique(array_map(fn ($x) => explode(':', $x)[1], array_slice($list, 1, 6)))));
        $this->assertSame(['ZZ4:near', 'MKWI1:general', 'LAIN1:other'], array_slice($list, 7));
    }

    public function test_tanpa_semester_mk_prodi_diurutkan_menurut_semester_saran(): void
    {
        $this->course('ZZ2', [[$this->adbi, 2, false]]);
        $this->course('ZZX', [[$this->adbi, null, false]]);
        $u = User::factory()->create();
        $u->forceFill(['program_id' => $this->adbi->id])->save();

        $list = $this->codes($u);
        $this->assertSame('ZZ2:program', $list[0]);
        $this->assertSame('ZZX:program', end($list));
        $this->assertCount(8, array_filter($list, fn ($x) => str_ends_with($x, ':program')));
    }

    public function test_pengguna_baru_adbi_melihat_enam_mk_semester_5_teratas(): void
    {
        $this->course('MKWI1', [[$this->manj, null, true]]);
        $u = User::factory()->create();
        $this->actingAs($u)->post('/profil', ['program_id' => $this->adbi->id, 'semester' => 5])->assertRedirect('/mata-kuliah');
        $top = array_slice($this->codes($u), 0, 6);
        $this->assertCount(6, array_filter($top, fn ($x) => str_ends_with($x, ':semester')));
        $this->get('/mata-kuliah')->assertOk()->assertSeeInOrder(['Program studi Anda · semester ini', 'ADBI4211', 'MK umum lintas program studi', 'MKWI1']);
    }

    public function test_daftar_lalu_profil_bisa_dilewati_dan_tetap_melihat_semua_mk(): void
    {
        $this->post('/daftar', ['name' => 'Baru', 'email' => 'baru@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'accept_tos' => '1'])->assertRedirect('/profil');
        $this->get('/profil')->assertOk()->assertSee('Lewati dulu');
        $this->post('/profil', ['skip' => 1])->assertRedirect('/mata-kuliah');
        $u = User::where('email', 'baru@contoh.id')->first();
        $this->assertNotNull($u->profiled_at);
        $this->assertNull($u->program_id);
        $this->get('/mata-kuliah')->assertOk()->assertSee('Isi profil agar rekomendasi lebih tepat')->assertSee('EKMA4483')->assertSee('FSAB4306');
    }

    public function test_ubah_profil_mengubah_urutan_tanpa_mengubah_enrolment(): void
    {
        $u = User::factory()->create();
        $u->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $before = $u->courses()->pluck('code')->all();
        $this->actingAs($u)->post('/profil', ['program_id' => $this->manj->id, 'semester' => 2]);
        $this->assertSame($before, $u->courses()->pluck('code')->all());
        $this->assertSame('other', Recommender::for($u->fresh())->firstWhere('course.code', 'FSAB4104')['group']);
        $this->actingAs($u)->post('/profil', ['program_id' => $this->adbi->id, 'semester' => 5]);
        $this->assertSame('semester', Recommender::for($u->fresh())->firstWhere('course.code', 'FSAB4104')['group']);
        $this->post('/profil', ['program_id' => 99999])->assertSessionHasErrors('program_id');
        $this->post('/profil', ['semester' => 20])->assertSessionHasErrors('semester');
    }

    public function test_keadaan_kosong_dan_permintaan_sekali_per_prodi_mk(): void
    {
        $u = User::factory()->create();
        $u->forceFill(['program_id' => $this->manj->id, 'profiled_at' => now()])->save();
        $this->actingAs($u)->get('/mata-kuliah')->assertSee('Bank soal untuk Manajemen belum tersedia')->assertSee('Beri tahu saya saat siap');
        $this->post('/permintaan')->assertRedirect('/mata-kuliah');
        $this->post('/permintaan')->assertRedirect('/mata-kuliah');
        $draft = $this->course('MANJ101', [[$this->manj, 1, false]]); // MK tanpa soal terbit
        $this->post('/permintaan', ['course_id' => $draft->id]);
        $this->post('/permintaan', ['course_id' => $draft->id]);
        $this->assertSame(2, CourseRequest::where('user_id', $u->id)->count());
        $this->get('/mata-kuliah')->assertSee('Anda akan diberi tahu')->assertSee('✓ Diminta');

        $adbiUser = User::factory()->create();
        $adbiUser->forceFill(['program_id' => $this->adbi->id])->save();
        $this->actingAs($adbiUser)->get('/mata-kuliah')->assertDontSee('belum tersedia');
    }

    public function test_admin_prodi_pemetaan_dan_laporan_permintaan(): void
    {
        $admin = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'admin'])->save());
        $pen = tap(User::factory()->create(), fn ($u) => $u->forceFill(['role' => 'penyusun'])->save());
        $m = User::factory()->create();
        $m->forceFill(['program_id' => $this->manj->id])->save();
        CourseRequest::record($m, $this->manj);

        $this->actingAs($pen)->get('/admin/program-studi')->assertForbidden();
        $this->actingAs($pen)->get('/admin/permintaan')->assertForbidden();
        $this->actingAs($admin)->get('/admin/program-studi')->assertOk()->assertSee('Ilmu Administrasi Bisnis');
        $this->actingAs($admin)->get('/admin/permintaan')->assertOk()->assertSee('Manajemen');
        $this->actingAs($admin)->get('/admin')->assertOk();

        $c = $this->course('MANJ201');
        Livewire::test(CoursesRelationManager::class, ['ownerRecord' => $this->manj, 'pageClass' => EditProgram::class])
            ->callTableAction('attach', data: ['recordId' => $c->id, 'suggested_semester' => 3, 'is_general' => false])
            ->assertHasNoTableActionErrors();
        $this->assertSame(3, (int) $this->manj->courses()->find($c->id)->pivot->suggested_semester);

        Livewire::actingAs($admin)->test(ListCourseRequests::class)->assertCanSeeTableRecords(\App\Filament\Resources\CourseRequests\CourseRequestResource::aggregated()->get())
            ->callAction('csv')->assertFileDownloaded();
    }

    public function test_tidak_ada_kolom_data_ut(): void
    {
        foreach (['users', 'programs', 'course_program', 'course_requests'] as $t) {
            foreach (Schema::getColumnListing($t) as $col) {
                $this->assertDoesNotMatchRegularExpression('/nim|sso|myut|ut_pass|kotobee/i', $col, "$t.$col");
            }
        }
    }
}

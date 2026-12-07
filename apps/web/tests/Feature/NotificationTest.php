<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Models\Announcement;
use App\Models\Course;
use App\Models\NotificationPreference;
use App\Models\Program;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use App\Notifications\UserNotice;
use App\Support\Notifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\TestCase;

/** PRD §4.10: satu pintu Notifier, preferensi, kategori wajib, anti-spam, kedaluwarsa, pengumuman bersegmen, pusat notifikasi. */
class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (array_filter(glob(database_path('seeders/banks/*.json')), fn ($f) => ! str_ends_with($f, 'courses.json')) as $f) {
            ImportBanks::importBank(json_decode(file_get_contents($f), true), 'published');
        }
        $this->admin = $this->user('admin');
    }

    private function user(string $role = 'mahasiswa', array $attrs = []): User
    {
        return tap(User::factory()->create($attrs), fn ($u) => $u->forceFill(['role' => $role])->save());
    }

    public function test_notifier_mengisi_templat_kolom_dan_menghapus_duplikat(): void
    {
        $m = $this->user();
        $this->assertTrue(Notifier::send($m, 'bank.tersedia', ['code' => 'EKMA4483', 'name' => 'Pengantar'], dedupe: 'EKMA4483'));
        $this->assertFalse(Notifier::send($m, 'bank.tersedia', ['code' => 'EKMA4483', 'name' => 'Pengantar'], dedupe: 'EKMA4483'));
        $n = $m->notifications()->first();
        $this->assertSame('Bank soal EKMA4483 sudah tersedia', $n->data['title']);
        $this->assertSame('bank.tersedia', $n->type_code);
        $this->assertNotNull($n->expires_at);
        $this->assertSame('penting', $n->data['priority']);
    }

    public function test_preferensi_kategori_opsional_dihormati_dan_wajib_tidak_bisa_dimatikan(): void
    {
        $m = $this->user();
        $this->actingAs($m)->get('/pengaturan/notifikasi')->assertOk()->assertSee('Wajib')->assertDontSee('Poin kontributor');
        // semua kotak dikosongkan → kategori opsional mati, kategori wajib tetap
        $this->actingAs($m)->post('/pengaturan/notifikasi', [])->assertRedirect();
        $this->assertFalse(NotificationPreference::where('user_id', $m->id)->where('category', 'bank_soal')->first()->in_app);
        $this->assertSame(0, NotificationPreference::where('user_id', $m->id)->where('category', 'keputusan')->count());
        $this->assertFalse(Notifier::send($m, 'bank.tersedia', ['code' => 'X', 'name' => 'Y']));
        $this->assertTrue(Notifier::send($m, 'kontributor.ditolak', ['note' => 'Kurang lengkap.']));
        // email opsional bawaannya mati, bisa dinyalakan
        $this->assertFalse(Notifier::wants($m, 'pengumuman', 'email'));
        $this->actingAs($m)->post('/pengaturan/notifikasi', ['in_app' => ['pengumuman' => 1], 'email' => ['pengumuman' => 1]]);
        $this->assertTrue(Notifier::wants($m, 'pengumuman', 'email'));
    }

    public function test_tautan_berhenti_berlangganan_hanya_kategori_opsional_dan_bertanda_tangan(): void
    {
        $m = $this->user();
        NotificationPreference::create(['user_id' => $m->id, 'category' => 'pengumuman', 'in_app' => true, 'email' => true]);
        $this->get("/berhenti-langganan/{$m->id}/pengumuman")->assertForbidden();
        $this->get(URL::signedRoute('notifikasi.berhenti', ['user' => $m->id, 'category' => 'pengumuman']))->assertOk()->assertSee('tidak akan lagi');
        $this->assertFalse(Notifier::wants($m, 'pengumuman', 'email'));
        $this->get(URL::signedRoute('notifikasi.berhenti', ['user' => $m->id, 'category' => 'akun']))->assertNotFound();
    }

    public function test_pembatas_laju_per_kategori(): void
    {
        config(['notifikasi.per_hour' => 2]);
        $m = $this->user();
        $this->assertTrue(Notifier::send($m, 'bank.tersedia', ['code' => 'A']));
        $this->assertTrue(Notifier::send($m, 'bank.tersedia', ['code' => 'B']));
        $this->assertFalse(Notifier::send($m, 'bank.tersedia', ['code' => 'C']));
        $this->assertTrue(Notifier::send($m, 'kontributor.ditolak', ['note' => 'x'])); // kategori lain tidak terpengaruh
    }

    public function test_kedaluwarsa_disembunyikan_lalu_dirapikan(): void
    {
        $m = $this->user();
        Notifier::send($m, 'bank.tersedia', ['code' => 'A']);
        $this->travel(31)->days();
        $this->assertSame(0, $this->actingAs($m)->getJson('/api/pemberitahuan')->assertOk()->json('unread'));
        $this->artisan('uo:rapikan-notifikasi')->assertSuccessful();
        $this->assertSame(0, $m->notifications()->count());
    }

    public function test_pusat_notifikasi_baca_baca_semua_hapus_dan_lonceng(): void
    {
        $m = $this->user();
        Notifier::send($m, 'bank.tersedia', ['code' => 'A', 'name' => 'Satu']);
        Notifier::send($m, 'kontributor.ditolak', ['note' => 'Kurang.']);
        $this->actingAs($m)->get('/mata-kuliah')->assertSee('2 belum dibaca');
        $page = $this->actingAs($m)->get('/pemberitahuan')->assertOk()->assertSee('Bank soal A sudah tersedia');
        $api = $this->actingAs($m)->getJson('/api/pemberitahuan')->assertOk()->json();
        $this->assertSame(2, $api['unread']);
        $this->actingAs($m)->postJson('/pemberitahuan/'.$api['items'][0]['id'].'/baca')->assertNoContent();
        $this->assertSame(1, $this->actingAs($m)->getJson('/api/pemberitahuan')->json('unread'));
        $this->actingAs($m)->post('/pemberitahuan/baca-semua')->assertRedirect();
        $this->assertSame(0, $this->actingAs($m)->getJson('/api/pemberitahuan')->json('unread'));
        $this->actingAs($m)->deleteJson('/pemberitahuan/'.$api['items'][1]['id'])->assertNoContent();
        $this->assertSame(1, $m->notifications()->count());
        // uuid yang diawali "a" tetap dikenali sebagai notifikasi personal, bukan pengumuman
        $n = $m->notifications()->first();
        $aid = 'a'.substr($n->id, 1);
        \Illuminate\Support\Facades\DB::table('notifications')->where('id', $n->id)->update(['id' => $aid, 'read_at' => null]);
        $this->actingAs($m)->postJson("/pemberitahuan/$aid/baca")->assertNoContent();
        $this->assertNotNull(\Illuminate\Support\Facades\DB::table('notifications')->where('id', $aid)->value('read_at'));
        // tidak bisa menyentuh notifikasi orang lain
        $other = $this->user();
        $this->flushSession();
        $this->actingAs($other)->deleteJson('/pemberitahuan/'.$api['items'][0]['id'])->assertNoContent();
        $this->assertSame(1, $m->notifications()->count());
        Auth::logout();
        $this->getJson('/api/pemberitahuan')->assertUnauthorized();
    }

    public function test_pengumuman_bersegmen_terjadwal_dan_statistik(): void
    {
        $adbi = Program::where('code', 'ADBI')->first();
        $ekma = Course::where('code', 'EKMA4483')->first();
        $a = $this->user('mahasiswa', ['program_id' => $adbi->id]);
        $b = $this->user();
        $k = $this->user('penyusun');
        $b->courses()->attach($ekma);
        $all = Announcement::create(['title' => 'Untuk semua', 'body' => 'Halo', 'segment' => ['type' => 'all'], 'priority' => 'info']);
        Announcement::create(['title' => 'Prodi ADBI', 'body' => 'x', 'segment' => ['type' => 'program', 'ids' => [$adbi->id]], 'priority' => 'penting']);
        Announcement::create(['title' => 'Peserta EKMA', 'body' => 'x', 'segment' => ['type' => 'course', 'ids' => [$ekma->id]]]);
        Announcement::create(['title' => 'Kontributor', 'body' => 'x', 'segment' => ['type' => 'contributor']]);
        Announcement::create(['title' => 'Nanti', 'body' => 'x', 'segment' => ['type' => 'all'], 'starts_at' => now()->addDay()]);
        Announcement::create(['title' => 'Lewat', 'body' => 'x', 'segment' => ['type' => 'all'], 'ends_at' => now()->subMinute()]);
        $titles = fn (User $u) => collect($this->actingAs($u)->getJson('/api/pemberitahuan')->json('items'))->pluck('title')->sort()->values()->all();
        $this->assertSame(['Prodi ADBI', 'Untuk semua'], $titles($a));
        $this->assertSame(['Peserta EKMA', 'Untuk semua'], $titles($b));
        $this->assertSame(['Kontributor', 'Untuk semua'], $titles($k));
        // pengumuman penting tampil sebagai banner di beranda simulator
        $this->assertSame('Prodi ADBI', $this->actingAs($a)->getJson('/api/bootstrap')->json('notices.0.title'));
        // dibaca & ditutup tercatat per pengguna tanpa menggandakan pengumuman
        $this->actingAs($a)->postJson("/pemberitahuan/a{$all->id}/baca")->assertNoContent();
        $this->actingAs($b)->deleteJson("/pemberitahuan/a{$all->id}")->assertNoContent();
        $this->assertSame(['Peserta EKMA'], $titles($b));
        $this->assertSame(2, $all->reads()->whereNotNull('read_at')->count());
        $this->assertSame(1, $all->reads()->whereNotNull('dismissed_at')->count());
        // pengguna di luar segmen tidak bisa menandai
        $this->actingAs($b)->postJson('/pemberitahuan/a'.Announcement::where('title', 'Prodi ADBI')->value('id').'/baca')->assertNotFound();
        $this->assertSame(1, Announcement::audience(['type' => 'program', 'ids' => [$adbi->id]])->count());
    }

    public function test_hanya_admin_membuat_pengumuman_dan_tercatat_di_audit(): void
    {
        $k = $this->user('penyusun');
        $this->actingAs($k)->get('/admin/pengumuman')->assertForbidden();
        Livewire::actingAs($this->admin)->test(CreateAnnouncement::class)
            ->fillForm(['title' => 'Jadwal UAS', 'body' => 'Cek jadwal Anda.', 'segment.type' => 'role', 'segment.roles' => ['mahasiswa'], 'priority' => 'info'])
            ->call('create')->assertHasNoFormErrors();
        $a = Announcement::first();
        $this->assertSame(['mahasiswa'], $a->segment['roles']);
        $this->assertSame($this->admin->id, $a->created_by);
        $this->assertTrue(QuestionAudit::where('action', 'pengumuman')->exists());
        Livewire::actingAs($this->admin)->test(ListAnnouncements::class)->assertCanSeeTableRecords([$a]);
    }

    public function test_penyusun_diberi_tahu_saat_soalnya_terbit_dan_dikembalikan(): void
    {
        $k = $this->user('penyusun');
        $ekma = Course::where('code', 'EKMA4483')->first();
        $k->contributorCourses()->attach($ekma);
        $q = Question::where('course_id', $ekma->id)->first();
        $q->forceFill(['author_id' => $k->id, 'status' => Question::REVIEW])->saveQuietly();
        $this->actingAs($this->admin);
        $q->update(['status' => Question::PUBLISHED]);
        $q->update(['status' => Question::DRAFT, 'review_note' => 'Kunci jawaban keliru.']);
        $codes = $k->notifications()->pluck('type_code')->all();
        $this->assertContains('soal.terbit', $codes);
        $this->assertContains('soal.dikembalikan', $codes);
        $body = $k->notifications()->where('type_code', 'soal.dikembalikan')->first()->data['body'];
        $this->assertStringContainsString('Kunci jawaban keliru.', $body);
        // penyusun yang mengubah statusnya sendiri tidak diberi tahu
        $this->actingAs($k);
        $before = $k->notifications()->count();
        $q->update(['status' => Question::REVIEW]);
        $this->assertSame($before, $k->notifications()->count());
    }

    public function test_tidak_ada_pemanggilan_notifikasi_di_luar_notifier(): void
    {
        $bad = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(app_path())) as $f) {
            if ($f->getExtension() !== 'php' || str_contains($f->getPathname(), 'Notifier.php') || str_contains($f->getPathname(), '/Notifications/')) {
                continue;
            }
            if (preg_match('/new UserNotice|->notify\(new|FilamentNotification::make\(\).*sendToDatabase/s', file_get_contents($f->getPathname()))) {
                $bad[] = $f->getFilename();
            }
        }
        // notifyAdmins permohonan kontributor memakai aksi khusus; sisanya harus lewat Notifier.
        $this->assertSame(['Contributor.php'], $bad);
    }
}

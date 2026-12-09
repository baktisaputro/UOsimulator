<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\ExtensionToken;
use App\Models\Question;
use App\Models\User;
use App\Support\Contributor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtensionSubmitTest extends TestCase
{
    use RefreshDatabase;

    private Course $course;

    protected function setUp(): void
    {
        parent::setUp();
        $this->course = Course::create(['code' => 'UJIA1001', 'name' => 'Uji', 'exam_n' => 50, 'exam_minutes' => 60]);
        $this->course->modules()->create(['number' => 1, 'title' => 'Modul satu']);
    }

    private function contributor(bool $agree = true): User
    {
        $u = User::factory()->create();
        $u->forceFill(['role' => 'penyusun'])->save();
        $u->contributorCourses()->attach($this->course->id);
        if ($agree) {
            Contributor::acceptAgreement($u);
        }

        return $u;
    }

    private function q(array $over = []): array
    {
        return array_merge(['type' => 'single', 'mod' => 1, 'kb' => 1, 'diff' => 1, 'q' => 'Pertanyaan uji?', 'opts' => ['A', 'B', 'C', 'D'], 'ans' => 0, 'exp' => 'Pembahasan uji.', 'src' => 'Modul 1 KB 1 (hlm. 1.2)'], $over);
    }

    private function api(string $raw, string $method, string $uri, array $body = [])
    {
        return $this->withHeaders(['Authorization' => "Bearer $raw", 'Accept' => 'application/json'])->json($method, "/api/ekstensi$uri", $body);
    }

    public function test_sambungkan_membuat_token_dan_menyerahkannya_sekali(): void
    {
        $u = $this->contributor();
        $this->actingAs($u)->get('/kontribusi/sambungkan')->assertOk()->assertSee('Sambungkan ekstensi ke akun saya');
        $r = $this->actingAs($u)->post('/kontribusi/sambungkan')->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        preg_match('/data-token="(uoe_[A-Za-z0-9]+)"/', $r->getContent(), $m);
        $this->assertNotEmpty($m);
        $this->assertDatabaseHas('extension_tokens', ['user_id' => $u->id, 'token_hash' => hash('sha256', $m[1])]);
        $this->assertDatabaseMissing('extension_tokens', ['token_hash' => $m[1]]);
        $this->api($m[1], 'GET', '/saya')->assertOk()->assertJson(['ok' => true, 'agreement' => true, 'courses' => [['code' => 'UJIA1001']]]);
    }

    public function test_mahasiswa_dan_belum_setuju_perjanjian_tidak_bisa_menyambung(): void
    {
        $m = User::factory()->create();
        $this->actingAs($m)->post('/kontribusi/sambungkan')->assertForbidden();
        $this->actingAs($this->contributor(false))->post('/kontribusi/sambungkan')->assertRedirect('/kontribusi');
        $this->assertDatabaseCount('extension_tokens', 0);
    }

    public function test_kirim_soal_masuk_draf_atau_langsung_ditinjau(): void
    {
        $u = $this->contributor();
        [, $raw] = ExtensionToken::issue($u);
        $r = $this->api($raw, 'POST', '/soal', ['code' => 'ujia1001', 'review' => true, 'questions' => [
            $this->q(['id' => 'UJIA1001-X1']),
            $this->q(['exp' => '']),                         // tersimpan sebagai draf, belum lengkap
            $this->q(['id' => 'UJIA1001-X1']),               // ID sudah ada → dilewati
            $this->q(['halaman_modul' => 'teks modul ...']), // kolom asing → ditolak
            $this->q(['q' => str_repeat('a', 2001)]),        // terlalu panjang → ditolak
        ]])->assertOk();
        $r->assertJsonPath('review', 1)->assertJsonCount(2, 'created')->assertJsonCount(1, 'skipped')->assertJsonCount(2, 'rejected');
        $this->assertSame('review', Question::where('ext_id', 'UJIA1001-X1')->value('status'));
        $auto = $r->json('created.1');
        $this->assertSame('draft', $auto['status']);
        $this->assertStringStartsWith('UJIA1001-N', $auto['id']);
        $this->assertContains('Pembahasan kosong', $auto['issues']);
        $this->assertSame($u->id, Question::where('ext_id', $auto['id'])->value('author_id'));
        $this->assertStringContainsString('Kolom tidak dikenal: halaman_modul', $r->json('rejected.0.reasons.0'));
        $this->assertDatabaseCount('questions', 2);
    }

    public function test_kiriman_ditolak_untuk_mk_lain_perjanjian_lama_dan_token_dicabut(): void
    {
        $u = $this->contributor();
        [$t, $raw] = ExtensionToken::issue($u);
        Course::create(['code' => 'LAIN2002', 'name' => 'Lain', 'exam_n' => 50, 'exam_minutes' => 60]);
        $this->api($raw, 'POST', '/soal', ['code' => 'LAIN2002', 'questions' => [$this->q()]])->assertForbidden();
        $this->api($raw, 'POST', '/soal', ['code' => 'UJIA1001', 'questions' => []])->assertStatus(422);
        \DB::table('terms_acceptances')->where('user_id', $u->id)->delete();
        $this->api($raw, 'POST', '/soal', ['code' => 'UJIA1001', 'questions' => [$this->q()]])->assertForbidden()->assertJsonPath('error', 'perjanjian');
        Contributor::acceptAgreement($u);
        $this->actingAs($u)->post("/kontribusi/sambungan/{$t->id}/putuskan")->assertRedirect('/kontribusi#sambungan');
        $this->api($raw, 'GET', '/saya')->assertUnauthorized();
        $this->api('uoe_salah', 'GET', '/saya')->assertUnauthorized();
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_peran_dicabut_atau_token_kedaluwarsa_tidak_berlaku(): void
    {
        $u = $this->contributor();
        [$t, $raw] = ExtensionToken::issue($u);
        $this->api($raw, 'DELETE', '/sambungan')->assertOk();
        $this->api($raw, 'GET', '/saya')->assertUnauthorized();
        [$t2, $raw2] = ExtensionToken::issue($u);
        $t2->update(['expires_at' => now()->subMinute()]);
        $this->api($raw2, 'GET', '/saya')->assertUnauthorized();
        [, $raw3] = ExtensionToken::issue($u);
        $u->forceFill(['role' => 'mahasiswa'])->save();
        $this->api($raw3, 'GET', '/saya')->assertUnauthorized();
    }

    public function test_api_tanpa_sesi_dan_csrf(): void
    {
        $u = $this->contributor();
        [, $raw] = ExtensionToken::issue($u);
        $r = $this->call('POST', '/api/ekstensi/soal', [], [], [], ['HTTP_AUTHORIZATION' => "Bearer $raw", 'CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            json_encode(['code' => 'UJIA1001', 'questions' => [$this->q()]]));
        $r->assertOk();
        $this->assertEmpty($r->headers->getCookies());
    }

    public function test_kartu_sambungan_di_halaman_kontribusi(): void
    {
        $u = $this->contributor();
        $this->actingAs($u)->get('/kontribusi')->assertSee('Kirim soal dari ekstensi')->assertSee('/kontribusi/sambungkan', false);
        ExtensionToken::issue($u);
        $this->actingAs($u)->get('/kontribusi')->assertSee('Putuskan');
    }
}

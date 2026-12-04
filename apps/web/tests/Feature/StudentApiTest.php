<?php

namespace Tests\Feature;

use App\Console\Commands\ImportBanks;
use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['ekma4483', 'fsab4104'] as $f) {
            ImportBanks::importBank(json_decode(file_get_contents(database_path("seeders/banks/$f.json")), true), 'published');
        }
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get('/')->assertRedirect('/masuk');
        $this->getJson('/api/bootstrap')->assertUnauthorized();
    }

    public function test_daftar_tidak_bisa_menyetel_peran(): void
    {
        $this->post('/daftar', ['name' => 'X', 'email' => 'x@contoh.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'role' => 'admin'])
            ->assertRedirect('/mata-kuliah');
        $this->assertSame('mahasiswa', User::where('email', 'x@contoh.id')->value('role'));
    }

    public function test_bootstrap_hanya_berisi_mk_yang_diikuti_dan_riwayat_milik_sendiri(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $ekma = Course::where('code', 'EKMA4483')->first();
        $a->courses()->attach($ekma);
        $b->courses()->attach($ekma);

        $h = ['id' => 'h1', 'code' => 'EKMA4483', 'mode' => 'ujian', 'score' => 80, 'at' => 1764800000000, 'qids' => ['EB-001']];
        $this->actingAs($a)->postJson('/api/attempts', ['h' => $h])->assertNoContent();
        $this->actingAs($a)->postJson('/api/attempts', ['h' => $h])->assertNoContent(); // idempoten

        $d = $this->actingAs($a)->getJson('/api/bootstrap')->assertOk()->json();
        $this->assertSame(['EKMA4483'], array_column($d['courses'], 'code'));
        $this->assertCount(1, $d['history']);
        $this->assertCount(0, $this->actingAs($b)->getJson('/api/bootstrap')->json('history'));

        $this->actingAs($a)->postJson('/api/attempts', ['h' => ['code' => 'FSAB4104'] + $h])->assertForbidden();
    }

    public function test_sesi_aktif_disimpan_dan_dihapus(): void
    {
        $u = User::factory()->create();
        $u->courses()->attach(Course::where('code', 'EKMA4483')->first());
        $this->actingAs($u)->putJson('/api/active', ['s' => ['code' => 'EKMA4483', 'pos' => 3]])->assertNoContent();
        $this->assertSame(3, $this->getJson('/api/bootstrap')->json('active.pos'));
        $this->deleteJson('/api/active')->assertNoContent();
        $this->assertNull($this->getJson('/api/bootstrap')->json('active'));
    }
}

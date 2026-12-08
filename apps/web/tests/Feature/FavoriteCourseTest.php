<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** MK favorit: hanya MK yang diikuti, tersimpan di server (antarperangkat), ikut di data awal beranda. */
class FavoriteCourseTest extends TestCase
{
    use RefreshDatabase;

    private function boot(User $u): array
    {
        preg_match('#window\.UO_API=(\{.*?\});?</script>#s', $this->actingAs($u)->get('/')->getContent(), $m);

        return collect(json_decode($m[1], true)['boot']['courses'])->pluck('fav', 'code')->all();
    }

    public function test_tandai_dan_lepas_favorit(): void
    {
        $u = User::factory()->create();
        $a = Course::create(['code' => 'EKMA4483', 'name' => 'e-Bisnis', 'is_active' => true]);
        $b = Course::create(['code' => 'FSAB4104', 'name' => 'Tata Kelola', 'is_active' => true]);
        $u->courses()->attach([$a->id, $b->id]);

        $this->assertSame(['EKMA4483' => false, 'FSAB4104' => false], $this->boot($u));
        $this->actingAs($u)->putJson('/api/favorit/FSAB4104', ['on' => true])->assertOk()->assertJson(['code' => 'FSAB4104', 'fav' => true]);
        $this->assertSame(['EKMA4483' => false, 'FSAB4104' => true], $this->boot($u));
        $this->actingAs($u)->putJson('/api/favorit/FSAB4104', ['on' => false])->assertOk();
        $this->assertSame(['EKMA4483' => false, 'FSAB4104' => false], $this->boot($u));
    }

    public function test_mk_yang_tidak_diikuti_dan_tamu_ditolak(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $c = Course::create(['code' => 'EKMA4483', 'name' => 'e-Bisnis', 'is_active' => true]);
        $other->courses()->attach($c->id);

        $this->actingAs($u)->putJson('/api/favorit/EKMA4483', ['on' => true])->assertNotFound();
        $this->actingAs($u)->putJson('/api/favorit/EKMA4483', ['on' => 'ya'])->assertStatus(422);
        $this->assertNull($other->courses()->first()->pivot->favorite_at);
        auth()->logout();
        $this->putJson('/api/favorit/EKMA4483', ['on' => true])->assertUnauthorized();
    }
}

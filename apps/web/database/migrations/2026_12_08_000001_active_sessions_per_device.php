<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PRD §4.9 A: sesi latihan berjalan per perangkat (dulu satu baris per akun, sehingga dua perangkat saling menimpa).
 * device_id = string acak dari cookie first-party (bukan sidik jari). Baris lama → device_id 'legacy'.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('active_sessions', fn (Blueprint $t) => $t->dropForeign(['user_id']));
        Schema::rename('active_sessions', 'active_sessions_old');
        Schema::create('active_sessions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('device_id', 40);
            $t->string('sid', 60)->nullable(); // id sesi ujian (data.id)
            $t->json('data');
            $t->timestamps();
            $t->unique(['user_id', 'device_id']);
            $t->index(['user_id', 'sid']);
        });
        foreach (DB::table('active_sessions_old')->get() as $r) {
            $d = json_decode($r->data, true) ?: [];
            DB::table('active_sessions')->insert(['user_id' => $r->user_id, 'device_id' => 'legacy', 'sid' => isset($d['id']) ? (string) $d['id'] : null,
                'data' => $r->data, 'created_at' => $r->created_at, 'updated_at' => $r->updated_at]);
        }
        Schema::drop('active_sessions_old');
    }

    public function down(): void
    {
        $latest = DB::table('active_sessions')->orderByDesc('updated_at')->get()->unique('user_id');
        Schema::drop('active_sessions');
        Schema::create('active_sessions', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->json('data');
            $t->timestamps();
        });
        foreach ($latest as $r) {
            DB::table('active_sessions')->insert(['user_id' => $r->user_id, 'data' => $r->data, 'created_at' => $r->created_at, 'updated_at' => $r->updated_at]);
        }
    }
};

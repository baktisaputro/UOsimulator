<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Hotfix 7 Des 2026: migrasi sesi per perangkat (PRD §4.9 A) sempat terpasang di produksi lewat deploy yang tidak
 * disengaja, sementara kodenya belum. Kembalikan active_sessions ke skema satu baris per akun (sesi terbaru per akun
 * dipertahankan) dan hapus catatan migrasinya, supaya migrasi itu berjalan normal saat fiturnya benar-benar dirilis.
 * Tidak melakukan apa pun bila tabel masih berskema lama (instalasi baru, lokal).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('active_sessions', 'device_id')) {
            return;
        }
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
        DB::table('migrations')->where('migration', '2026_12_08_000001_active_sessions_per_device')->delete();
    }

    public function down(): void {}
};

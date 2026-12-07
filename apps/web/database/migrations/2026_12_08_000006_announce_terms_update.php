<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * S&K versi 2026-12-08 (klausul kode undangan, PRD §4.8) diumumkan di aplikasi sesuai S&K §7.
 * Hanya bila sudah ada pengguna (instalasi berjalan); basis data baru/uji tidak mendapat pengumuman ini.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('users')->exists()) {
            return;
        }
        DB::table('announcements')->insert([
            'title' => 'Syarat & Ketentuan diperbarui',
            'body' => 'Kami menambahkan bagian tentang kode undangan: yang tercatat hanya hubungan undangan, tanpa identitas atau riwayat latihan. Tidak ada kewajiban baru bagi Anda.',
            'url' => '/syarat', 'segment' => json_encode(['type' => 'all']), 'priority' => 'info',
            'starts_at' => now(), 'ends_at' => now()->addDays(30), 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('announcements')->where('title', 'Syarat & Ketentuan diperbarui')->delete();
    }
};

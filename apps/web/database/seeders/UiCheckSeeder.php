<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\Program;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Data untuk pagar mutu UI di CI (PRD §4.13 C): akun admin uji dan satu MK "keadaan terburuk"
 * (nama sangat panjang, belum punya bank soal). Hanya untuk basis data uji, jangan di produksi.
 */
class UiCheckSeeder extends Seeder
{
    public function run(): void
    {
        abort_if(app()->isProduction(), 500, 'UiCheckSeeder tidak boleh dijalankan di produksi.');

        User::forceCreate([
            'name' => 'Admin Uji', 'email' => env('UO_ADMIN_EMAIL', 'admin@uji.id'),
            'password' => bcrypt(env('UO_ADMIN_PASS', 'rahasia123')), 'role' => 'admin', 'email_verified_at' => now(),
        ]);

        $c = Course::create([
            'code' => 'UJIX9999',
            'name' => 'Mata Kuliah Uji Dengan Nama Yang Sangat Panjang Sekali Untuk Memastikan Tata Letak Tidak Meluap Di Layar Kecil',
            'exam_n' => 50, 'exam_minutes' => 60,
        ]);
        $p = Program::where('name', 'Ilmu Administrasi Bisnis')->first();
        $p?->courses()->attach($c->id, ['suggested_semester' => 5, 'is_general' => false]);

        // Pengumuman penting: memeriksa banner di beranda simulator dan halaman Pemberitahuan.
        \App\Models\Announcement::create(['title' => 'Jadwal pemeliharaan server pada akhir pekan ini untuk peningkatan kecepatan', 'body' => 'Simulator tetap bisa dipakai luring; jawaban tersinkron otomatis setelah server kembali.',
            'url' => '/mata-kuliah', 'segment' => ['type' => 'all'], 'priority' => 'penting']);
    }
}

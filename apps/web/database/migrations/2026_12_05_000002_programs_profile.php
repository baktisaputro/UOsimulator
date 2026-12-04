<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * PRD §4.4: katalog program studi, pemetaan MK ↔ prodi (+ semester saran), profil pengguna,
 * dan permintaan bank soal. Tidak ada kolom NIM / data akun UT (§5).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('programs', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();
            $t->string('name', 120);
            $t->string('faculty', 120)->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('course_program', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('suggested_semester')->nullable();
            $t->boolean('is_general')->default(false); // MK umum lintas prodi (mis. MKWI)
            $t->unique(['course_id', 'program_id']);
        });

        Schema::table('users', function (Blueprint $t) {
            $t->foreignId('program_id')->nullable()->after('role')->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('semester')->nullable()->after('program_id');
            $t->timestamp('profiled_at')->nullable()->after('semester'); // diisi saat profil disimpan atau dilewati
        });

        Schema::create('course_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('program_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->nullable()->constrained()->cascadeOnDelete();
            // Kunci unik yang juga berlaku saat course_id null (NULL dianggap berbeda oleh indeks unik biasa).
            $t->string('dedupe_key', 60)->unique();
            $t->timestamp('created_at')->useCurrent();
        });

        // Katalog awal. Hanya Ilmu Administrasi Bisnis yang sudah punya bank soal; sisanya agar
        // pengguna prodi lain bisa memilih prodinya dan meminta bank soal. Lengkapi/ubah lewat panel admin.
        $now = now();
        $programs = [
            ['ADBI', 'Ilmu Administrasi Bisnis', 'FHISIP'],
            ['ADNE', 'Ilmu Administrasi Negara', 'FHISIP'],
            ['KOMU', 'Ilmu Komunikasi', 'FHISIP'],
            ['PEMR', 'Ilmu Pemerintahan', 'FHISIP'],
            ['SOSI', 'Sosiologi', 'FHISIP'],
            ['HUKM', 'Ilmu Hukum', 'FHISIP'],
            ['PERP', 'Ilmu Perpustakaan', 'FHISIP'],
            ['MANJ', 'Manajemen', 'FE'],
            ['AKUN', 'Akuntansi', 'FE'],
            ['EKPB', 'Ekonomi Pembangunan', 'FE'],
            ['PGSD', 'Pendidikan Guru Sekolah Dasar', 'FKIP'],
            ['PAUD', 'Pendidikan Guru PAUD', 'FKIP'],
            ['SIIN', 'Sistem Informasi', 'FST'],
            ['AGRI', 'Agribisnis', 'FST'],
        ];
        DB::table('programs')->insert(array_map(fn ($p) => ['code' => $p[0], 'name' => $p[1], 'faculty' => $p[2], 'created_at' => $now, 'updated_at' => $now], $programs));

        // MK yang sudah ada = MK semester 5 Administrasi Bisnis.
        $adbi = DB::table('programs')->where('code', 'ADBI')->value('id');
        foreach (DB::table('courses')->pluck('id') as $cid) {
            DB::table('course_program')->insert(['course_id' => $cid, 'program_id' => $adbi, 'suggested_semester' => 5, 'is_general' => false]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('course_requests');
        Schema::table('users', function (Blueprint $t) {
            $t->dropConstrainedForeignId('program_id');
            $t->dropColumn(['semester', 'profiled_at']);
        });
        Schema::dropIfExists('course_program');
        Schema::dropIfExists('programs');
    }
};

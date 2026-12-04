<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * Skema UO Platform. Catatan PRD §5: tidak ada kolom untuk kredensial UT,
 * dan tidak ada tabel untuk teks BMP mentah, hanya karya turunan (soal).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('mahasiswa')->after('password'); // mahasiswa | penyusun | admin
        });

        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->string('code', 20)->unique();      // EKMA4483
            $t->string('lib_code', 30)->nullable(); // EKMA448301 (kode BMP di perpustakaan)
            $t->string('name');
            $t->unsignedTinyInteger('sks')->nullable();
            $t->string('authors')->nullable();
            $t->unsignedSmallInteger('exam_n')->default(50);
            $t->unsignedSmallInteger('exam_minutes')->default(60);
            $t->boolean('exam_calc')->default(false);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('modules', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->unsignedTinyInteger('number');
            $t->string('title');
            $t->unique(['course_id', 'number']);
        });

        Schema::create('questions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('ext_id', 30);                 // EB-019: ID stabil yang dipakai riwayat
            $t->string('type', 12);                   // single|multiple|combo|cause|analysis|essay
            $t->unsignedTinyInteger('mod');
            $t->unsignedTinyInteger('kb')->default(1);
            $t->unsignedTinyInteger('diff')->default(2); // 1 mudah, 2 sedang, 3 sulit
            $t->string('topic')->nullable();
            $t->string('src')->nullable();            // rujukan modul/halaman
            $t->json('body');                         // q, stmt, reason, stmts, opts, comboOpts, ans, exp, model, rubric
            $t->string('status', 12)->default('draft'); // draft | review | published
            $t->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('review_note')->nullable();
            $t->timestamps();
            $t->unique(['course_id', 'ext_id']);
            $t->index(['course_id', 'status']);
        });

        Schema::create('enrolments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->unique(['user_id', 'course_id']);
        });

        Schema::create('attempts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('client_id', 40);              // id 'h…' dari simulator
            $t->string('mode', 12);
            $t->decimal('score', 5, 1);
            $t->json('data');                         // objek riwayat lengkap dari simulator
            $t->timestamp('finished_at');
            $t->timestamps();
            $t->unique(['user_id', 'client_id']);
            $t->index(['user_id', 'course_id', 'finished_at']);
        });

        Schema::create('active_sessions', function (Blueprint $t) {
            $t->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $t->json('data');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('active_sessions');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('enrolments');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('modules');
        Schema::dropIfExists('courses');
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn('role'));
    }
};

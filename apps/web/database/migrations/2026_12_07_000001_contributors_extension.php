<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** PRD §4.5: permohonan kontributor, MK yang boleh dikontribusikan, rilis & unduhan ekstensi, persetujuan syarat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contributor_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('submitted')->index(); // submitted | approved | rejected
            $t->string('statement_version', 20);
            $t->json('course_ids');                                  // MK yang diajukan
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('review_note', 500)->nullable();
            $t->timestamp('reviewed_at')->nullable();
            $t->timestamps();
        });

        Schema::create('contributor_courses', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id', 'course_id']);
        });

        Schema::create('terms_acceptances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('version', 20);
            $t->timestamp('created_at')->useCurrent();
            $t->unique(['user_id', 'version']);
        });

        Schema::create('extension_releases', function (Blueprint $t) {
            $t->id();
            $t->string('version', 20)->unique();
            $t->string('file_path');
            $t->char('sha256', 64);
            $t->unsignedInteger('size');
            $t->text('changelog')->nullable();
            $t->string('status', 10)->default('available'); // latest | available | revoked
            $t->timestamp('released_at')->nullable();
            $t->timestamps();
        });

        Schema::create('extension_downloads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('release_id')->constrained('extension_releases')->cascadeOnDelete();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        // Penyusun yang sudah ada sebelum §4.5 tetap bisa bekerja: diberi akses ke semua MK yang ada.
        $now = now();
        foreach (DB::table('users')->where('role', 'penyusun')->pluck('id') as $uid) {
            foreach (DB::table('courses')->pluck('id') as $cid) {
                DB::table('contributor_courses')->insert(['user_id' => $uid, 'course_id' => $cid, 'created_at' => $now, 'updated_at' => $now]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('extension_downloads');
        Schema::dropIfExists('extension_releases');
        Schema::dropIfExists('terms_acceptances');
        Schema::dropIfExists('contributor_courses');
        Schema::dropIfExists('contributor_applications');
    }
};

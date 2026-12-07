<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PRD §4.5: S&K saat registrasi, permohonan kontributor (dengan daftar tunggu & retensi kontak), cakupan MK,
 * permintaan tambahan cakupan, persetujuan Perjanjian Kontributor, rilis & unduhan ekstensi, notifikasi.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('terms_accepted_version', 20)->nullable();
            $t->timestamp('terms_accepted_at')->nullable();
        });

        Schema::table('course_requests', function (Blueprint $t) {
            $t->timestamp('notified_at')->nullable(); // pemberitahuan "bank soal sudah tersedia" (§4.5 penghubung)
        });

        Schema::create('contributor_applications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('status', 12)->default('pending')->index(); // pending | approved | rejected | waitlisted | revoked
            // Potret isian saat diajukan: mengubah profil tidak mengubah permohonan, dan sebaliknya.
            $t->string('full_name', 100);
            $t->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $t->string('program_other', 120)->nullable();
            $t->unsignedTinyInteger('semester');
            $t->string('contact_email', 190)->nullable();
            $t->string('whatsapp', 20)->nullable();
            $t->boolean('allow_recontact')->default(false);
            $t->timestamp('recontact_consented_at')->nullable();
            $t->timestamp('contact_purged_at')->nullable();
            $t->string('terms_version', 20);
            $t->string('agreement_version', 20);
            $t->timestamp('accepted_at');
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
        });

        Schema::create('contributor_application_courses', function (Blueprint $t) {
            $t->foreignId('application_id')->constrained('contributor_applications')->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->primary(['application_id', 'course_id']);
        });

        Schema::create('contributor_courses', function (Blueprint $t) {
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->timestamps();
            $t->primary(['user_id', 'course_id']);
        });

        Schema::create('contributor_scope_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained()->cascadeOnDelete();
            $t->string('status', 10)->default('pending')->index(); // pending | approved | rejected
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('review_note', 500)->nullable();
            $t->timestamps();
        });

        // Persetujuan Perjanjian Kontributor per versi (wajib ulang saat versi berubah).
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

        // Notifikasi database: lonceng Filament untuk admin, dan pemberitahuan di aplikasi untuk pengguna.
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $t) {
                $t->uuid('id')->primary();
                $t->string('type');
                $t->morphs('notifiable');
                $t->text('data');
                $t->timestamp('read_at')->nullable();
                $t->timestamps();
            });
        }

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
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('extension_downloads');
        Schema::dropIfExists('extension_releases');
        Schema::dropIfExists('terms_acceptances');
        Schema::dropIfExists('contributor_scope_requests');
        Schema::dropIfExists('contributor_courses');
        Schema::dropIfExists('contributor_application_courses');
        Schema::dropIfExists('contributor_applications');
        Schema::table('course_requests', fn (Blueprint $t) => $t->dropColumn('notified_at'));
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['terms_accepted_version', 'terms_accepted_at']));
    }
};

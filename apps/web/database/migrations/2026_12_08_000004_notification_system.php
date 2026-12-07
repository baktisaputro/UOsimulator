<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD §4.10: sistem notifikasi umum. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $t) {
            $t->string('type_code', 60)->nullable()->index();
            $t->string('dedupe_key', 120)->nullable()->index();
            $t->timestamp('expires_at')->nullable()->index();
        });
        Schema::create('notification_preferences', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('category', 30);
            $t->boolean('in_app')->default(true);
            $t->boolean('email')->default(false);
            $t->unique(['user_id', 'category']);
        });
        Schema::create('announcements', function (Blueprint $t) {
            $t->id();
            $t->string('title', 120);
            $t->string('body', 500);
            $t->string('url', 255)->nullable();
            $t->json('segment');
            $t->string('priority', 10)->default('info');
            $t->timestamp('starts_at')->nullable()->index();
            $t->timestamp('ends_at')->nullable()->index();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('announcement_reads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('announcement_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->timestamp('read_at')->nullable();
            $t->timestamp('dismissed_at')->nullable();
            $t->unique(['announcement_id', 'user_id']);
        });
        Schema::create('notification_deliveries', function (Blueprint $t) {
            $t->id();
            $t->uuid('notification_id')->nullable()->index();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('type_code', 60)->nullable();
            $t->string('channel', 20);
            $t->string('status', 20);
            $t->string('error', 255)->nullable();
            $t->timestamp('sent_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_deliveries');
        Schema::dropIfExists('announcement_reads');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('notification_preferences');
        Schema::table('notifications', fn (Blueprint $t) => $t->dropColumn(['type_code', 'dedupe_key', 'expires_at']));
    }
};

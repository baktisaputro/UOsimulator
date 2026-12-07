<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD §4.9: sinyal berbagi akun (angka saja), statistik ajakan (agregat), dan 2FA panel. */
return new class extends Migration
{
    public function up(): void
    {
        // Aktivitas per akun per perangkat belajar per hari. device_id = string acak cookie first-party (bukan sidik jari).
        Schema::create('device_activity', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('device_id', 40);
            $t->date('day');
            $t->unsignedSmallInteger('overlaps')->default(0);
            $t->unsignedSmallInteger('takeovers')->default(0);
            $t->timestamp('last_at')->nullable();
            $t->unique(['user_id', 'device_id', 'day']);
            $t->index('day');
        });
        // Hanya angka: tanpa IP, user agent, atau identitas perangkat.
        Schema::create('account_signals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 20)->default('shared_use');
            $t->json('counts')->nullable();
            $t->timestamp('first_flagged_at')->nullable();
            $t->timestamp('last_evaluated_at')->nullable();
            $t->timestamp('below_since')->nullable();
            $t->timestamp('cleared_at')->nullable();
            $t->timestamp('message_shown_at')->nullable();
            $t->unique(['user_id', 'type']);
        });
        Schema::create('invite_prompt_stats', function (Blueprint $t) {
            $t->id();
            $t->date('day');
            $t->string('placement', 12);
            $t->string('event', 12);
            $t->unsignedInteger('n')->default(0);
            $t->unique(['day', 'placement', 'event']);
        });
        Schema::table('users', function (Blueprint $t) {
            $t->text('app_authentication_secret')->nullable();
            $t->text('app_authentication_recovery_codes')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['app_authentication_secret', 'app_authentication_recovery_codes']));
        Schema::dropIfExists('invite_prompt_stats');
        Schema::dropIfExists('account_signals');
        Schema::dropIfExists('device_activity');
    }
};

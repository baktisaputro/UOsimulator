<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Token API v1 untuk aplikasi (docs/migrasi-nsh.md §4): satu token per perangkat. Hanya hash yang disimpan.
 * device_id menggantikan cookie uo_dev; pw_fp = sidik hash kata sandi saat token dibuat (ganti sandi -> token mati).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_tokens', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->string('device_id', 24);
            $t->string('label', 80)->nullable();
            $t->string('pw_fp', 64);
            $t->timestamp('last_used_at')->nullable();
            $t->timestamp('expires_at');
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'revoked_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_tokens');
    }
};

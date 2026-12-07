<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD §4.8: hanya atribusi. Tidak ada kolom imbalan/trial/pembelian; kelak tabel terpisah mengacu ke referrals.id. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referral_codes', function (Blueprint $t) {
            $t->id();
            $t->string('code', 32)->unique();
            $t->string('type', 10); // personal | campaign
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('label', 120)->nullable();
            $t->string('source_note', 255)->nullable();
            $t->unsignedInteger('max_uses')->nullable();
            $t->timestamp('expires_at')->nullable();
            $t->boolean('active')->default(true);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
            $t->index(['type', 'user_id']);
        });
        Schema::create('referrals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('invitee_id')->unique()->constrained('users')->cascadeOnDelete();
            $t->foreignId('inviter_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('code_id')->nullable()->constrained('referral_codes')->nullOnDelete();
            $t->string('attributed_via', 10); // link | form | profile | admin
            $t->timestamp('attributed_at');
            $t->string('status', 10)->default('active'); // active | void
            $t->foreignId('voided_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('voided_at')->nullable();
            $t->string('void_reason', 255)->nullable();
            $t->index(['code_id', 'attributed_at']);
            $t->index('inviter_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('referral_codes');
    }
};

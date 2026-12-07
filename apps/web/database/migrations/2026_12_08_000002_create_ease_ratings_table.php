<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PRD §4.12 D: pertanyaan satu butir "Seberapa mudah simulasi ini bagi Anda?" (1–5).
 * Sengaja tanpa user_id: jawaban hanya dipakai secara agregat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ease_ratings', function (Blueprint $t) {
            $t->id();
            $t->string('course_code', 20)->nullable();
            $t->string('mode', 12)->nullable();
            $t->unsignedTinyInteger('score');
            $t->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ease_ratings');
    }
};

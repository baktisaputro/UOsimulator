<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** PRD §4.14 E: kata kunci pencarian MK yang tidak menemukan hasil, agregat tanpa identitas. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('search_misses', function (Blueprint $t) {
            $t->id();
            $t->string('term', 40)->unique();
            $t->unsignedInteger('hits')->default(1);
            $t->timestamp('last_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('search_misses');
    }
};

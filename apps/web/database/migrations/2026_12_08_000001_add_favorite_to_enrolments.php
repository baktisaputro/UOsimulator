<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** MK favorit per pengguna (kartu beranda bisa ditandai bintang; tampil paling atas, tersinkron antarperangkat). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enrolments', fn (Blueprint $t) => $t->timestamp('favorite_at')->nullable()->after('course_id'));
    }

    public function down(): void
    {
        Schema::table('enrolments', fn (Blueprint $t) => $t->dropColumn('favorite_at'));
    }
};

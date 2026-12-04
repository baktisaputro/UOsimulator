<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * PRD §4.3: audit log perubahan bank soal, status validasi struktur soal, ambang nilai per MK.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('question_audits', function (Blueprint $t) {
            $t->id();
            // Sengaja tanpa foreign key: riwayat tetap ada walau soal/penggunanya dihapus.
            $t->unsignedBigInteger('question_id')->nullable()->index();
            $t->unsignedBigInteger('course_id')->nullable()->index();
            $t->string('ext_id', 30)->nullable();
            $t->unsignedBigInteger('user_id')->nullable();
            $t->string('user_name', 100)->nullable();   // salinan nama saat itu
            $t->string('action', 12);                    // created|updated|status|deleted|imported|duplicated
            $t->json('changes')->nullable();             // {field: [sebelum, sesudah]}
            $t->string('note', 255)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::table('questions', function (Blueprint $t) {
            $t->json('issues')->nullable()->after('body'); // hasil validasi struktur; null = valid
        });

        Schema::table('courses', function (Blueprint $t) {
            $t->unsignedTinyInteger('min_score')->default(30)->after('exam_calc'); // ambang nilai minimum (%)
        });

        // Status validasi untuk soal yang sudah ada (tanpa memicu audit log).
        \App\Models\Question::query()->each(function ($q) {
            $issues = \App\Support\QuestionValidator::check($q);
            if ($issues) {
                \Illuminate\Support\Facades\DB::table('questions')->where('id', $q->id)->update(['issues' => json_encode($issues)]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('question_audits');
        Schema::table('questions', fn (Blueprint $t) => $t->dropColumn('issues'));
        Schema::table('courses', fn (Blueprint $t) => $t->dropColumn('min_score'));
    }
};

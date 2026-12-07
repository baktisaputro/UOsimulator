<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** PRD §4.6: buku besar poin (hanya ditambah) + aturan poin berversi. Penukaran belum dibangun. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('point_ledger', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->integer('delta');                                   // boleh negatif
            $t->string('reason', 24)->index();                      // soal_terbit | bonus_kualitas | soal_ditarik | penyesuaian_admin | (kelak) penukaran
            $t->unsignedBigInteger('question_id')->nullable()->index(); // tanpa FK: riwayat tetap utuh walau soal dihapus
            $t->timestamp('available_at')->index();
            $t->unsignedBigInteger('created_by')->nullable();       // admin untuk penyesuaian manual
            $t->string('note', 255)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        // Satu tabel untuk nilai poin per jenis soal dan pengaturan (tunda/batas). Perubahan = baris baru.
        Schema::create('point_rules', function (Blueprint $t) {
            $t->id();
            $t->string('reason', 24);                 // soal_terbit | tunda_hari | batas_harian | batas_mingguan
            $t->string('question_type', 12)->nullable();
            $t->integer('points');                    // nilai poin, atau jumlah hari / batas untuk pengaturan
            $t->timestamp('effective_from')->useCurrent();
            $t->boolean('active')->default(true);
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();
            $t->index(['reason', 'question_type', 'active']);
        });

        $now = now();
        $rows = [];
        foreach (['single' => 10, 'multiple' => 10, 'cause' => 10, 'combo' => 15, 'analysis' => 15, 'essay' => 20] as $type => $pts) {
            $rows[] = ['reason' => 'soal_terbit', 'question_type' => $type, 'points' => $pts];
        }
        $rows[] = ['reason' => 'tunda_hari', 'question_type' => null, 'points' => 14];
        $rows[] = ['reason' => 'batas_harian', 'question_type' => null, 'points' => 200];
        $rows[] = ['reason' => 'batas_mingguan', 'question_type' => null, 'points' => 600];
        DB::table('point_rules')->insert(array_map(fn ($r) => $r + ['effective_from' => $now, 'active' => true, 'created_at' => $now, 'updated_at' => $now], $rows));
    }

    public function down(): void
    {
        Schema::dropIfExists('point_rules');
        Schema::dropIfExists('point_ledger');
    }
};

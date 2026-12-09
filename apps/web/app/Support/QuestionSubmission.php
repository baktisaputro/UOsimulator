<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Question;
use App\Models\QuestionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Kiriman soal dari ekstensi (PRD §4.5): hanya skema soal yang diterima, tidak pernah teks modul.
 * Kolom di luar skema ditolak, panjang teks dibatasi, soal masuk sebagai draf milik pengirim
 * (opsional langsung diajukan untuk ditinjau bila strukturnya lengkap). Pesan dalam bahasa awam.
 */
class QuestionSubmission
{
    public const MAX_QUESTIONS = 200;

    /** Kolom soal yang boleh dikirim, beserta batas panjang teks per nilai. */
    public const FIELDS = [
        'id' => 30, 'type' => 20, 'mod' => 4, 'kb' => 4, 'diff' => 2, 'topic' => 120, 'src' => 200,
        'q' => 2000, 'stmt' => 1500, 'reason' => 1500, 'stmts' => 600, 'opts' => 600, 'comboOpts' => 200,
        'ans' => 20, 'exp' => 3000, 'model' => 3000, 'rubric' => 600,
    ];

    /**
     * @param  array<int, mixed>  $questions
     * @return array{course: string, created: list<array>, skipped: list<array>, rejected: list<array>, review: int}
     */
    public static function submit(User $user, Course $course, array $questions, bool $forReview): array
    {
        $out = ['course' => $course->code, 'created' => [], 'skipped' => [], 'rejected' => [], 'review' => 0];

        DB::transaction(function () use ($user, $course, $questions, $forReview, &$out) {
            QuestionAudit::within(['action' => 'imported', 'note' => 'Kiriman ekstensi '.$course->code], function () use ($user, $course, $questions, $forReview, &$out) {
                foreach (array_values($questions) as $i => $q) {
                    $no = $i + 1;
                    $label = is_array($q) && is_string($q['id'] ?? null) && $q['id'] !== '' ? $q['id'] : "soal ke-$no";
                    $why = self::problems($q);
                    if ($why) {
                        $out['rejected'][] = ['no' => $no, 'id' => $label, 'reasons' => $why];

                        continue;
                    }
                    if (blank($q['id'] ?? null)) {
                        $q['id'] = QuestionFormData::nextExtId($course->id);
                    }
                    if ($course->questions()->where('ext_id', $q['id'])->exists()) {
                        $out['skipped'][] = ['no' => $no, 'id' => $q['id'], 'reasons' => ['ID soal ini sudah ada di bank soal. Ganti ID-nya atau kosongkan agar dibuat otomatis.']];

                        continue;
                    }
                    $question = $course->questions()->create(Question::attributesFromSimulator($q) + ['status' => Question::DRAFT, 'author_id' => $user->id]);
                    $issues = (array) ($question->issues ?? []);
                    if ($forReview && ! $issues) {
                        $question->update(['status' => Question::REVIEW]);
                        $out['review']++;
                    }
                    $out['created'][] = ['no' => $no, 'id' => $question->ext_id, 'status' => $question->status, 'issues' => array_values($issues)];
                }
            });
        });

        return $out;
    }

    /** @return list<string> alasan penolakan sebelum disimpan; kosong = boleh disimpan sebagai draf */
    public static function problems(mixed $q): array
    {
        if (! is_array($q) || array_is_list($q)) {
            return ['Bentuk soal tidak dikenali (harus berupa objek dengan kolom seperti "type", "q", "opts").'];
        }
        $why = [];
        $unknown = array_diff(array_keys($q), array_keys(self::FIELDS));
        if ($unknown) {
            $why[] = 'Kolom tidak dikenal: '.implode(', ', array_slice($unknown, 0, 5)).'. Hanya kolom soal yang boleh dikirim (lihat contoh di panduan).';
        }
        if (! array_key_exists($q['type'] ?? null, Question::TYPES)) {
            $why[] = 'Jenis soal ("type") harus salah satu: '.implode(', ', array_keys(Question::TYPES)).'.';
        }
        if (! is_numeric($q['mod'] ?? null) || (int) $q['mod'] < 1) {
            $why[] = 'Nomor modul ("mod") wajib diisi angka, mis. 2.';
        }
        if (isset($q['id']) && (! is_string($q['id']) || ! preg_match('/^[A-Za-z0-9][A-Za-z0-9._-]{0,29}$/', $q['id']))) {
            $why[] = 'ID soal hanya boleh huruf, angka, titik, garis bawah, dan tanda hubung (maks. 30). Kosongkan agar dibuat otomatis.';
        }
        foreach (self::FIELDS as $field => $max) {
            if (! array_key_exists($field, $q)) {
                continue;
            }
            foreach (self::strings($q[$field]) as $s) {
                if (mb_strlen($s) > $max) {
                    $why[] = "Teks di kolom \"$field\" terlalu panjang (maks. $max karakter). Tulis ringkas dengan kata-kata Anda sendiri; jangan menempelkan teks modul.";
                    break;
                }
            }
        }

        return $why;
    }

    /** @return list<string> */
    private static function strings(mixed $v): array
    {
        if (is_string($v)) {
            return [$v];
        }
        if (! is_array($v)) {
            return [];
        }
        $out = [];
        array_walk_recursive($v, function ($x) use (&$out) {
            if (is_string($x)) {
                $out[] = $x;
            }
        });

        return $out;
    }
}

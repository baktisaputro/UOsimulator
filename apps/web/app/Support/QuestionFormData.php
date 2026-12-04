<?php

namespace App\Support;

use App\Models\Course;
use App\Models\Question;
use Illuminate\Validation\ValidationException;

/**
 * Memetakan body JSON soal (format simulator) <-> isian form Filament.
 * Form memakai field datar per jenis soal supaya tiap jenis punya input jawaban yang jelas.
 */
class QuestionFormData
{
    public const CAUSE = [
        'Pernyataan benar, alasan benar, keduanya berhubungan sebab-akibat',
        'Pernyataan benar, alasan benar, tetapi tidak berhubungan sebab-akibat',
        'Pernyataan benar, alasan salah',
        'Pernyataan salah, alasan benar',
        'Pernyataan dan alasan keduanya salah',
    ];

    public static function toForm(array $data): array
    {
        $b = $data['body'] ?? [];
        $type = $data['type'] ?? 'single';
        $ans = $b['ans'] ?? null;
        $f = [
            'q' => $b['q'] ?? null,
            'stmt' => $b['stmt'] ?? null,
            'reason' => $b['reason'] ?? null,
            'exp' => $b['exp'] ?? null,
            'model' => $b['model'] ?? null,
            'rubric' => $b['rubric'] ?? [],
            'stmts' => $type === 'combo' ? ($b['stmts'] ?? []) : [],
            'combo_opts' => $b['comboOpts'] ?? [],
            'ans_combo' => $type === 'combo' ? $ans : null,
            'ans_cause' => $type === 'cause' ? $ans : null,
            'choices' => [],
            'tf_items' => [],
        ];
        if (in_array($type, ['single', 'multiple'], true)) {
            $right = $type === 'multiple' ? (array) $ans : [$ans];
            foreach ($b['opts'] ?? [] as $i => $t) {
                $f['choices'][] = ['text' => $t, 'correct' => in_array($i, $right, true)];
            }
        }
        if ($type === 'analysis') {
            foreach ($b['stmts'] ?? [] as $i => $t) {
                $f['tf_items'][] = ['text' => $t, 'true' => (bool) ($ans[$i] ?? false)];
            }
        }
        unset($data['body']);

        return array_merge($data, $f);
    }

    public static function fromForm(array $f, ?Question $record = null): array
    {
        $type = $f['type'];
        // Repeater sederhana bisa berisi string atau ['text' => ...], tergantung tahap state Filament.
        $list = fn ($k) => array_values(array_filter(array_map(fn ($v) => trim(is_array($v) ? (string) ($v['text'] ?? '') : (string) $v), (array) ($f[$k] ?? [])), 'strlen'));
        $err = [];
        $body = ['exp' => $f['exp'] ?? null];

        switch ($type) {
            case 'single':
            case 'multiple':
                $choices = array_values(array_filter((array) ($f['choices'] ?? []), fn ($c) => trim($c['text'] ?? '') !== ''));
                $body['q'] = $f['q'];
                $body['opts'] = array_map(fn ($c) => trim($c['text']), $choices);
                $right = array_keys(array_filter(array_map(fn ($c) => ! empty($c['correct']), $choices)));
                if (count($body['opts']) < 2) {
                    $err['data.choices'] = 'Minimal 2 pilihan jawaban.';
                }
                if ($type === 'single' && count($right) !== 1) {
                    $err['data.choices'] = 'Pilihan ganda harus punya tepat satu jawaban benar.';
                }
                if ($type === 'multiple' && count($right) < 1) {
                    $err['data.choices'] = 'Tandai minimal satu jawaban benar.';
                }
                $body['ans'] = $type === 'single' ? ($right[0] ?? null) : $right;
                break;
            case 'combo':
                $body['q'] = $f['q'];
                $body['stmts'] = $list('stmts');
                $body['comboOpts'] = $list('combo_opts');
                $body['ans'] = isset($f['ans_combo']) ? (int) $f['ans_combo'] : null;
                if (count($body['stmts']) < 2) {
                    $err['data.stmts'] = 'Minimal 2 pernyataan bernomor.';
                }
                if (count($body['comboOpts']) < 2) {
                    $err['data.combo_opts'] = 'Minimal 2 pilihan kombinasi.';
                }
                if ($body['ans'] === null || $body['ans'] >= count($body['comboOpts'])) {
                    $err['data.ans_combo'] = 'Pilih kombinasi yang benar.';
                }
                break;
            case 'cause':
                $body['stmt'] = $f['stmt'];
                $body['reason'] = $f['reason'];
                $body['ans'] = isset($f['ans_cause']) ? (int) $f['ans_cause'] : null;
                if ($body['ans'] === null) {
                    $err['data.ans_cause'] = 'Pilih jawaban sebab-akibat yang benar.';
                }
                break;
            case 'analysis':
                $items = array_values(array_filter((array) ($f['tf_items'] ?? []), fn ($c) => trim($c['text'] ?? '') !== ''));
                $body['q'] = $f['q'] ?: 'Tentukan benar (B) atau salah (S) untuk setiap pernyataan.';
                $body['stmts'] = array_map(fn ($c) => trim($c['text']), $items);
                $body['ans'] = array_map(fn ($c) => ! empty($c['true']), $items);
                if (count($items) < 2) {
                    $err['data.tf_items'] = 'Minimal 2 pernyataan.';
                }
                break;
            case 'essay':
                $body['q'] = $f['q'];
                $body['model'] = $f['model'] ?? null;
                $body['rubric'] = $list('rubric');
                unset($body['exp']);
                if (! $body['rubric']) {
                    $err['data.rubric'] = 'Esai butuh minimal satu poin rubrik.';
                }
                break;
        }
        if ($type !== 'essay' && blank($body['exp'])) {
            $err['data.exp'] = 'Pembahasan wajib diisi.';
        }
        if ($err) {
            throw ValidationException::withMessages($err);
        }

        $out = array_intersect_key($f, array_flip(['course_id', 'ext_id', 'type', 'mod', 'kb', 'diff', 'topic', 'src']));
        $out['body'] = array_filter($body, fn ($v) => $v !== null);
        if (blank($out['ext_id'] ?? null)) {
            $out['ext_id'] = $record?->ext_id ?? self::nextExtId((int) $f['course_id']);
        }

        return $out;
    }

    public static function nextExtId(int $courseId): string
    {
        $code = Course::findOrFail($courseId)->code;
        $n = Question::where('course_id', $courseId)->where('ext_id', 'like', "$code-N%")->count() + 1;
        do {
            $id = sprintf('%s-N%03d', $code, $n++);
        } while (Question::where('course_id', $courseId)->where('ext_id', $id)->exists());

        return $id;
    }
}

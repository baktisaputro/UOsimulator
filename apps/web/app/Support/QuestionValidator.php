<?php

namespace App\Support;

use App\Models\Module;
use App\Models\Question;

/**
 * Validasi struktur soal (PRD §4.3): field wajib, indeks jawaban valid per jenis, modul ada.
 * Dipakai untuk semua jalur masuk (form, impor JSON, duplikat), hasilnya disimpan di questions.issues.
 */
class QuestionValidator
{
    /** @return list<string> daftar masalah; kosong = valid */
    public static function check(Question $q): array
    {
        $b = (array) ($q->body ?? []);
        $e = [];
        $txt = fn ($v) => is_string($v) && trim($v) !== '';
        $list = fn ($v, int $min) => is_array($v) && count($v) >= $min && count(array_filter($v, $txt)) === count($v);
        $idx = fn ($v, int $n) => is_int($v) && $v >= 0 && $v < $n;

        if (! array_key_exists($q->type, Question::TYPES)) {
            return ["Jenis soal tidak dikenal: {$q->type}"];
        }
        if (! $txt($q->ext_id)) {
            $e[] = 'ID soal kosong';
        }
        if (! $txt($q->src)) {
            $e[] = 'Rujukan BMP kosong';
        }
        if ($q->course_id && ! Module::where('course_id', $q->course_id)->where('number', $q->mod)->exists()) {
            $e[] = "Modul M{$q->mod} tidak ada di mata kuliah ini";
        }
        if ($q->kb < 1) {
            $e[] = 'KB harus ≥ 1';
        }
        if (! in_array((int) $q->diff, [1, 2, 3], true)) {
            $e[] = 'Kesulitan harus 1–3';
        }
        if ($q->type !== 'essay' && ! $txt($b['exp'] ?? null)) {
            $e[] = 'Pembahasan kosong';
        }

        switch ($q->type) {
            case 'single':
            case 'multiple':
                if (! $txt($b['q'] ?? null)) {
                    $e[] = 'Pertanyaan kosong';
                }
                $opts = $b['opts'] ?? null;
                if (! $list($opts, 2)) {
                    $e[] = 'Minimal 2 pilihan jawaban terisi';
                    break;
                }
                if ($q->type === 'single' && ! $idx($b['ans'] ?? null, count($opts))) {
                    $e[] = 'Kunci pilihan ganda harus satu indeks pilihan yang valid';
                }
                if ($q->type === 'multiple') {
                    $ans = $b['ans'] ?? null;
                    if (! is_array($ans) || ! $ans || count(array_unique($ans)) !== count($ans) || array_filter($ans, fn ($a) => ! $idx($a, count($opts)))) {
                        $e[] = 'Kunci jawaban ganda harus daftar indeks pilihan yang valid dan unik';
                    }
                }
                break;
            case 'combo':
                if (! $txt($b['q'] ?? null)) {
                    $e[] = 'Pertanyaan kosong';
                }
                if (! $list($b['stmts'] ?? null, 2)) {
                    $e[] = 'Minimal 2 pernyataan bernomor';
                }
                if (! $list($b['comboOpts'] ?? null, 2)) {
                    $e[] = 'Minimal 2 pilihan kombinasi';
                } elseif (! $idx($b['ans'] ?? null, count($b['comboOpts']))) {
                    $e[] = 'Kunci kombinasi tidak valid';
                }
                break;
            case 'cause':
                if (! $txt($b['stmt'] ?? null)) {
                    $e[] = 'Pernyataan kosong';
                }
                if (! $txt($b['reason'] ?? null)) {
                    $e[] = 'Alasan kosong';
                }
                if (! $idx($b['ans'] ?? null, 5)) {
                    $e[] = 'Kunci sebab-akibat harus 0–4 (A–E)';
                }
                break;
            case 'analysis':
                $st = $b['stmts'] ?? null;
                if (! $list($st, 2)) {
                    $e[] = 'Minimal 2 pernyataan benar/salah';
                } elseif (! is_array($b['ans'] ?? null) || count($b['ans']) !== count($st) || array_filter($b['ans'], fn ($a) => ! is_bool($a))) {
                    $e[] = 'Kunci benar/salah harus satu nilai B/S per pernyataan';
                }
                break;
            case 'essay':
                if (! $txt($b['q'] ?? null)) {
                    $e[] = 'Pertanyaan kosong';
                }
                if (! $list($b['rubric'] ?? null, 1)) {
                    $e[] = 'Rubrik penilaian kosong';
                }
                break;
        }

        return $e;
    }
}

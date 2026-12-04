<?php

namespace App\Console\Commands;

use App\Models\Course;
use App\Models\Question;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Impor bank soal format simulator (data/*.json) ke database.
 * Aman diulang: MK, modul, dan soal di-upsert berdasarkan kode / ext_id.
 */
class ImportBanks extends Command
{
    protected $signature = 'uo:import-banks
        {path? : Folder berisi courses.json + file bank soal (bawaan: database/seeders/banks)}
        {--status=published : Status untuk soal BARU (draft|review|published)}';

    protected $description = 'Impor bank soal JSON simulator ke database';

    public function handle(): int
    {
        $dir = rtrim($this->argument('path') ?? database_path('seeders/banks'), '/');
        $status = $this->option('status');
        if (! array_key_exists($status, Question::STATUSES)) {
            $this->error("Status tidak dikenal: $status");

            return self::FAILURE;
        }
        $list = json_decode(file_get_contents("$dir/courses.json"), true);

        foreach ($list as $c) {
            $file = $dir.'/'.basename($c['file'] ?? '');
            if (empty($c['file']) || ! is_file($file)) {
                $this->warn("Lewati {$c['code']}: file bank tidak ada");
                continue;
            }
            $bank = json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            [$new, $upd] = self::importBank($bank, $status, $c['libCode'] ?? null);
            $this->info(sprintf('%-9s %3d soal baru, %3d diperbarui', $bank['code'], $new, $upd));
        }

        return self::SUCCESS;
    }

    /** @return array{0:int,1:int} jumlah soal baru dan diperbarui */
    public static function importBank(array $bank, string $statusForNew, ?string $libCode = null, ?int $authorId = null): array
    {
        return DB::transaction(function () use ($bank, $statusForNew, $libCode, $authorId) {
            $course = Course::updateOrCreate(['code' => $bank['code']], array_filter([
                'lib_code' => $bank['libCode'] ?? $libCode,
                'name' => $bank['name'],
                'sks' => $bank['sks'] ?? null,
                'authors' => $bank['authors'] ?? null,
                'exam_n' => $bank['exam']['n'] ?? 50,
                'exam_minutes' => $bank['exam']['minutes'] ?? 60,
                'exam_calc' => (bool) ($bank['exam']['calc'] ?? false),
            ], fn ($v) => $v !== null));
            foreach ($bank['modules'] ?? [] as $no => $title) {
                $course->modules()->updateOrCreate(['number' => (int) $no], ['title' => $title]);
            }
            $new = $upd = 0;
            foreach ($bank['questions'] as $q) {
                $attrs = Question::attributesFromSimulator($q);
                $existing = $course->questions()->where('ext_id', $attrs['ext_id'])->first();
                if ($existing) {
                    $existing->update($attrs);
                    $upd++;
                } else {
                    $course->questions()->create($attrs + ['status' => $statusForNew, 'author_id' => $authorId]);
                    $new++;
                }
            }

            return [$new, $upd];
        });
    }
}

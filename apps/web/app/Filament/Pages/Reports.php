<?php

namespace App\Filament\Pages;

use App\Models\Course;
use App\Support\Reports as ReportData;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $navigationLabel = 'Laporan';

    protected static ?string $title = 'Laporan';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?int $navigationSort = 0;

    protected static ?string $slug = 'laporan';

    protected string $view = 'filament.pages.reports';

    #[Url]
    public ?string $course = null;

    #[Url]
    public ?string $from = null;

    #[Url]
    public ?string $to = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->from ??= CarbonImmutable::today()->subDays(29)->toDateString();
        $this->to ??= CarbonImmutable::today()->toDateString();
    }

    public function preset(int $days): void
    {
        $this->from = CarbonImmutable::today()->subDays($days - 1)->toDateString();
        $this->to = CarbonImmutable::today()->toDateString();
    }

    public function data(): ReportData
    {
        $from = rescue(fn () => CarbonImmutable::parse($this->from)->startOfDay(), CarbonImmutable::today()->subDays(29), false);
        $to = rescue(fn () => CarbonImmutable::parse($this->to)->endOfDay(), CarbonImmutable::now()->endOfDay(), false);
        if ($from > $to) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        return new ReportData($from, $to, $this->course ? (int) $this->course : null);
    }

    protected function getViewData(): array
    {
        $r = $this->data();
        $selected = $this->course ? Course::with('modules')->find($this->course) : null;

        return [
            'courses' => Course::orderBy('code')->get(['id', 'code', 'name']),
            'overview' => $r->overview(),
            'perCourse' => $r->perCourse(),
            'selected' => $selected,
            'modules' => $selected ? $r->modules($selected) : [],
            'hardest' => $selected ? $r->hardestQuestions($selected) : [],
            'students' => $r->students(),
            'pass' => ReportData::PASS,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make([
                Action::make('csvStudents')->label('Progres mahasiswa (CSV)')->action(fn () => $this->csv('mahasiswa', ['Nama', 'Email', 'Sesi', 'MK', 'Rata-rata', 'Terbaik', 'Terakhir', 'Waktu terakhir', 'Tren'],
                    array_map(fn ($s) => [$s['name'], $s['email'], $s['sessions'], $s['courses'], $s['avg_score'], $s['best_score'], $s['last_score'], $s['last_at']->format('Y-m-d H:i'), $s['trend']], $this->data()->students()))),
                Action::make('csvCourses')->label('Ringkasan per MK (CSV)')->action(fn () => $this->csv('per-mk', ['Kode', 'Nama', 'Terdaftar', 'Aktif', 'Sesi', 'Rata-rata', 'Lolos ambang MK (%)', 'Modul terlemah'],
                    array_map(fn ($c) => [$c['code'], $c['name'], $c['students'], $c['active'], $c['sessions'], $c['avg_score'], $c['pass_rate'], $c['weakest']], $this->data()->perCourse()))),
                Action::make('csvHardest')->label('Soal tersulit (CSV)')->visible(fn () => (bool) $this->course)
                    ->action(fn () => $this->csv('soal-tersulit', ['ID', 'Modul', 'Jenis', 'Muncul', 'Salah', 'Tingkat salah (%)', 'Soal'],
                        array_map(fn ($q) => [$q['id'], $q['module'], $q['type'], $q['seen'], $q['wrong'], $q['rate'], $q['text']], $this->data()->hardestQuestions(Course::findOrFail($this->course), 1, 500)))),
            ])->label('Ekspor')->icon('heroicon-o-arrow-down-tray')->button()->color('gray'),
        ];
    }

    private function csv(string $name, array $head, array $rows): StreamedResponse
    {
        $r = $this->data();
        $file = sprintf('uo-%s-%s_%s.csv', $name, $r->from->toDateString(), $r->to->toDateString());

        return response()->streamDownload(function () use ($head, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
            fputcsv($out, $head, ';');
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'".$v : $v, $row), ';');
            }
            fclose($out);
        }, $file, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}

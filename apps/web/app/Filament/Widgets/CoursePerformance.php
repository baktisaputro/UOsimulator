<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\Reports as ReportsPage;
use App\Models\Course;
use App\Support\Reports;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class CoursePerformance extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        $stats = collect(Reports::lastDays(30)->perCourse())->keyBy('id');
        $s = fn (string $k) => fn (Course $record) => $stats[$record->id][$k] ?? null;

        return $table
            ->heading('Per mata kuliah · 30 hari')
            ->query(Course::query()->orderBy('code'))
            ->paginated(false)
            ->columns([
                TextColumn::make('code')->label('MK')->fontFamily('mono')->description(fn (Course $record) => $record->name),
                TextColumn::make('students')->label('Terdaftar')->state($s('students'))->numeric(),
                TextColumn::make('active')->label('Aktif')->state($s('active'))->numeric(),
                TextColumn::make('sessions')->label('Simulasi')->state($s('sessions'))->numeric(),
                TextColumn::make('avg')->label('Rata-rata')->state($s('avg_score'))->placeholder('Belum ada')
                    ->badge()->color(fn ($state) => $state === null ? 'gray' : ($state >= 60 ? 'success' : ($state >= Reports::PASS ? 'warning' : 'danger'))),
                TextColumn::make('pass')->label('Mencapai batas minimum')->state($s('pass_rate'))->placeholder('Belum ada')->suffix('%'),
                TextColumn::make('weakest')->label('Modul terlemah')->state($s('weakest'))->placeholder('Belum ada')->wrap(),
            ])
            ->recordActions([
                Action::make('report')->label('Laporan')->icon('heroicon-o-document-chart-bar')
                    ->url(fn (Course $record) => ReportsPage::getUrl(['course' => $record->id])),
            ]);
    }
}

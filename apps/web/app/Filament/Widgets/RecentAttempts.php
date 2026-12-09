<?php

namespace App\Filament\Widgets;

use App\Models\Attempt;
use App\Support\Reports;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class RecentAttempts extends TableWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Simulasi terbaru')
            ->description('10 simulasi terakhir. Riwayat lengkap ada di menu Riwayat Simulasi.')
            // Tanpa paginasi: dasbor cukup punya satu navigasi halaman (axe landmark-unique, audit antislop 001).
            ->query(Attempt::query()->with(['user', 'course'])->latest('finished_at')->limit(10))
            ->paginated(false)
            ->columns([
                TextColumn::make('finished_at')->label('Waktu')->since()->tooltip(fn (Attempt $record) => $record->finished_at->translatedFormat('d M Y H:i')),
                TextColumn::make('user.name')->label('Mahasiswa')->description(fn (Attempt $record) => $record->user?->email),
                TextColumn::make('course.code')->label('MK')->fontFamily('mono'),
                TextColumn::make('mode')->label('Mode')->badge()->formatStateUsing(fn ($state) => ucfirst($state)),
                TextColumn::make('score')->label('Nilai')->badge()
                    ->color(fn ($state, Attempt $record) => $state >= 60 ? 'success' : ($state >= ($record->course?->min_score ?? Reports::PASS) ? 'warning' : 'danger')),
                TextColumn::make('detail')->label('Benar')->state(fn (Attempt $record) => ($record->data['correct'] ?? '?').'/'.($record->data['total'] ?? '?')),
            ]);
    }
}

<?php

namespace App\Filament\Widgets;

use App\Models\Program;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

/** Jumlah pengguna per program studi (PRD §4.4). */
class ProgramUsers extends TableWidget
{
    protected static ?int $sort = 5;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pengguna per program studi')
            ->description(fn () => \App\Models\User::where('role', 'mahasiswa')->whereNull('program_id')->count().' mahasiswa belum mengisi program studi.')
            ->query(Program::query()->withCount(['users' => fn (Builder $q) => $q->where('role', 'mahasiswa'), 'requests', 'courses'])
                ->where(fn (Builder $q) => $q->whereHas('users')->orWhereHas('requests')))
            ->defaultSort('users_count', 'desc')
            ->columns([
                TextColumn::make('name')->label('Program studi')->description(fn (Program $record) => $record->faculty),
                TextColumn::make('users_count')->label('Mahasiswa')->sortable(),
                TextColumn::make('courses_count')->label('MK tersedia')->sortable(),
                TextColumn::make('requests_count')->label('Permintaan bank soal')->sortable(),
            ])
            ->emptyStateHeading('Belum ada mahasiswa dengan program studi')
            ->paginated([5, 10]);
    }
}

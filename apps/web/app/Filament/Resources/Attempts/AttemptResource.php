<?php

namespace App\Filament\Resources\Attempts;

use App\Models\Attempt;
use App\Support\Reports;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Riwayat sesi simulasi semua mahasiswa (hanya baca, admin). */
class AttemptResource extends Resource
{
    protected static ?string $navigationLabel = 'Riwayat Simulasi';

    protected static ?string $model = Attempt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $modelLabel = 'simulasi';

    protected static ?string $pluralModelLabel = 'riwayat simulasi';

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'course']))
            ->defaultSort('finished_at', 'desc')
            ->columns([
                TextColumn::make('finished_at')->label('Selesai')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('user.name')->label('Mahasiswa')->description(fn (Attempt $record) => $record->user?->email)
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")->orWhere('email', 'like', "%{$search}%"))),
                TextColumn::make('course.code')->label('MK')->fontFamily('mono')->sortable(),
                TextColumn::make('mode')->badge()->formatStateUsing(fn ($state) => ucfirst($state)),
                TextColumn::make('score')->label('Nilai')->sortable()->badge()
                    ->color(fn ($state, Attempt $record) => $state >= 60 ? 'success' : ($state >= ($record->course?->min_score ?? Reports::PASS) ? 'warning' : 'danger')),
                TextColumn::make('result')->label('Benar / salah / kosong')
                    ->state(fn (Attempt $record) => sprintf('%s / %s / %s dari %s', $record->data['correct'] ?? '?', $record->data['wrong'] ?? '?', $record->data['blank'] ?? '?', $record->data['total'] ?? '?')),
                TextColumn::make('duration')->label('Durasi')
                    ->state(fn (Attempt $record) => isset($record->data['durationSec']) ? gmdate($record->data['durationSec'] >= 3600 ? 'G:i:s' : 'i:s', (int) $record->data['durationSec']) : 'Tidak tercatat'),
            ])
            ->filters([
                SelectFilter::make('course_id')->label('Mata kuliah')->relationship('course', 'code'),
                SelectFilter::make('mode')->options(['ujian' => 'Ujian', 'belajar' => 'Belajar', 'evaluasi' => 'Evaluasi']),
                Filter::make('below')->label('Di bawah batas minimum MK')->query(fn (Builder $query) => $query->whereRaw('score < coalesce((select min_score from courses where courses.id = attempts.course_id), ?)', [Reports::PASS])),
                Filter::make('period')->schema([
                    DatePicker::make('from')->label('Dari'),
                    DatePicker::make('to')->label('Sampai'),
                ])->query(fn (Builder $query, array $data) => $query
                    ->when($data['from'] ?? null, fn ($q, $d) => $q->whereDate('finished_at', '>=', $d))
                    ->when($data['to'] ?? null, fn ($q, $d) => $q->whereDate('finished_at', '<=', $d))),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAttempts::route('/')];
    }
}

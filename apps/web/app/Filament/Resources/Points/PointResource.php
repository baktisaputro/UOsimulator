<?php

namespace App\Filament\Resources\Points;

use App\Models\PointEntry;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.6: laporan poin per kontributor (diperoleh, dibatalkan, penyesuaian, tersedia, tertunda). */
class PointResource extends Resource
{
    protected static ?string $navigationLabel = 'Poin Kontributor';

    protected static ?string $model = PointEntry::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedStar;

    protected static string|\UnitEnum|null $navigationGroup = 'Kontributor';

    protected static ?string $modelLabel = 'poin kontributor';

    protected static ?string $pluralModelLabel = 'poin kontributor';

    protected static ?string $slug = 'poin';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    /** Satu baris per kontributor. */
    public static function summary(): Builder
    {
        $now = now()->toDateTimeString();

        return PointEntry::query()
            ->selectRaw("MIN(id) as id, user_id,
                SUM(CASE WHEN reason IN ('soal_terbit','bonus_kualitas') THEN delta ELSE 0 END) as earned,
                SUM(CASE WHEN reason = 'soal_ditarik' THEN -delta ELSE 0 END) as cancelled,
                SUM(CASE WHEN reason = 'penyesuaian_admin' THEN delta ELSE 0 END) as adjusted,
                SUM(CASE WHEN available_at <= ? THEN delta ELSE 0 END) as available,
                SUM(CASE WHEN available_at > ? THEN delta ELSE 0 END) as pending,
                SUM(CASE WHEN reason = 'soal_terbit' THEN 1 ELSE 0 END) as published_n,
                MAX(created_at) as last_at", [$now, $now])
            ->groupBy('user_id')
            ->with('user');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(self::summary())
            ->defaultSort('available', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Kontributor')->description(fn ($record) => $record->user?->email),
                TextColumn::make('published_n')->label('Soal berpoin')->numeric()->sortable(),
                TextColumn::make('earned')->label('Diperoleh')->numeric()->sortable(),
                TextColumn::make('cancelled')->label('Dibatalkan')->numeric()->color('danger')->sortable(),
                TextColumn::make('adjusted')->label('Penyesuaian')->numeric()->sortable(),
                TextColumn::make('pending')->label('Tertunda')->numeric()->color('warning')->sortable(),
                TextColumn::make('available')->label('Tersedia')->numeric()->weight('bold')->sortable(),
                TextColumn::make('last_at')->label('Terakhir')->since()->sortable(),
            ])
            ->emptyStateHeading('Belum ada poin')
            ->emptyStateDescription('Poin tercatat saat soal kontributor diterbitkan.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListPoints::route('/')];
    }
}

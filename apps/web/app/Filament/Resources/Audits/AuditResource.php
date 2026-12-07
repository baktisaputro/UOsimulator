<?php

namespace App\Filament\Resources\Audits;

use App\Filament\Support\AuditColumns;
use App\Models\QuestionAudit;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Audit log semua perubahan bank soal (PRD §4.3): siapa mengubah apa, kapan. Hanya baca, admin. */
class AuditResource extends Resource
{
    protected static ?string $navigationLabel = 'Riwayat Perubahan';

    protected static ?string $model = QuestionAudit::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $modelLabel = 'catatan perubahan';

    protected static ?string $pluralModelLabel = 'riwayat perubahan';

    protected static ?string $slug = 'audit';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['course', 'question']))
            ->defaultSort('created_at', 'desc')
            ->columns(AuditColumns::make(true))
            ->emptyStateHeading('Belum ada perubahan tercatat')
            ->emptyStateDescription('Pencatatan dimulai sejak audit log diaktifkan (5 Des 2026). Setiap buat, ubah, ubah status, hapus, impor, dan duplikat soal akan muncul di sini.')
            ->filters([
                SelectFilter::make('course_id')->label('Mata kuliah')->relationship('course', 'code'),
                SelectFilter::make('action')->label('Aksi')->options(QuestionAudit::ACTIONS),
                SelectFilter::make('user_id')->label('Oleh')->options(fn () => QuestionAudit::query()->whereNotNull('user_id')->distinct()->pluck('user_name', 'user_id')->all()),
            ]);
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListAudits::route('/')];
    }
}

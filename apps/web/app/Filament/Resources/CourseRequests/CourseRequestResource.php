<?php

namespace App\Filament\Resources\CourseRequests;

use App\Models\CourseRequest;
use App\Models\Program;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Laporan permintaan bank soal (PRD §4.4): jumlah per prodi/MK, terbanyak di atas. */
class CourseRequestResource extends Resource
{
    protected static ?string $navigationLabel = 'Permintaan Mahasiswa (MK Baru)';

    protected static ?string $model = CourseRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|\UnitEnum|null $navigationGroup = 'Kebutuhan konten';

    protected static ?string $modelLabel = 'permintaan MK baru';

    protected static ?string $pluralModelLabel = 'permintaan mahasiswa (MK baru)';

    protected static ?string $slug = 'permintaan';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    /** Satu baris per prodi + MK (MK kosong = permintaan untuk prodi secara umum). */
    public static function aggregated(): Builder
    {
        return CourseRequest::query()
            ->selectRaw('MIN(id) as id, program_id, course_id, COUNT(*) as total, MAX(created_at) as last_at')
            ->groupBy('program_id', 'course_id')
            ->with(['program', 'course']);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->query(self::aggregated())
            ->defaultSort('total', 'desc')
            ->columns([
                TextColumn::make('program.name')->label('Program studi')->description(fn ($record) => $record->program?->faculty),
                TextColumn::make('course.code')->label('Mata kuliah')->placeholder('Seluruh prodi')
                    ->description(fn ($record) => $record->course?->name),
                TextColumn::make('total')->label('Peminta')->sortable()->badge()->color('warning'),
                TextColumn::make('last_at')->label('Terakhir')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('program_id')->label('Program studi')->options(fn () => Program::orderBy('name')->pluck('name', 'id')->all())])
            ->emptyStateHeading('Belum ada permintaan')
            ->emptyStateDescription('Permintaan muncul saat mahasiswa menekan "Beri tahu saya saat siap" untuk prodi/MK yang belum punya bank soal.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListCourseRequests::route('/')];
    }
}

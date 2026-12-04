<?php

namespace App\Filament\Resources\Programs;

use App\Models\Program;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Katalog program studi & pemetaan MK (PRD §4.4). Admin saja. */
class ProgramResource extends Resource
{
    protected static ?string $model = Program::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|\UnitEnum|null $navigationGroup = 'Konten';

    protected static ?string $modelLabel = 'program studi';

    protected static ?string $pluralModelLabel = 'program studi';

    protected static ?string $slug = 'program-studi';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return self::canViewAny(); }
    public static function canEdit(Model $record): bool { return self::canViewAny(); }
    public static function canDelete(Model $record): bool { return self::canViewAny() && ! $record->users()->exists(); }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')->label('Kode')->required()->maxLength(20)->unique(ignoreRecord: true),
            TextInput::make('name')->label('Nama program studi')->required()->maxLength(120),
            TextInput::make('faculty')->label('Fakultas')->maxLength(120)->placeholder('mis. FHISIP'),
            Toggle::make('is_active')->label('Aktif (bisa dipilih di profil)')->default(true)->inline(false),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->withCount(['courses', 'users', 'requests']))
            ->defaultSort('name')
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama')->searchable()->sortable(),
                TextColumn::make('faculty')->label('Fakultas')->sortable(),
                TextColumn::make('courses_count')->label('MK')->sortable(),
                TextColumn::make('users_count')->label('Pengguna')->sortable(),
                TextColumn::make('requests_count')->label('Permintaan')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->filters([SelectFilter::make('faculty')->label('Fakultas')->options(fn () => Program::whereNotNull('faculty')->distinct()->orderBy('faculty')->pluck('faculty', 'faculty')->all())])
            ->recordActions([EditAction::make()]);
    }

    public static function getRelations(): array
    {
        return [RelationManagers\CoursesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrograms::route('/'),
            'create' => Pages\CreateProgram::route('/create'),
            'edit' => Pages\EditProgram::route('/{record}/edit'),
        ];
    }
}

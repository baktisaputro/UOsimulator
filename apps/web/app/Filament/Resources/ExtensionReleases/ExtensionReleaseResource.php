<?php

namespace App\Filament\Resources\ExtensionReleases;

use App\Models\ExtensionRelease;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.5: Manajemen → Rilis Ekstensi. Zip disimpan di storage privat; checksum & versi manifest diperiksa server. */
class ExtensionReleaseResource extends Resource
{
    protected static ?string $navigationLabel = 'Rilis Ekstensi';

    protected static ?string $model = ExtensionRelease::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPuzzlePiece;

    protected static string|\UnitEnum|null $navigationGroup = 'Kontributor';

    protected static ?string $modelLabel = 'rilis ekstensi';

    protected static ?string $pluralModelLabel = 'rilis ekstensi';

    protected static ?string $slug = 'rilis-ekstensi';

    protected static ?int $navigationSort = 5;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('version')->label('Nomor versi')->required()->maxLength(20)
                ->regex('/^\d+(\.\d+){1,3}$/')->unique(ignoreRecord: true)->disabledOn('edit')
                ->helperText('Harus sama dengan "version" di manifest.json dalam zip, mis. 0.2.0'),
            FileUpload::make('file_path')->label('Paket zip')->disk('local')->directory(config('kontributor.extension_dir'))
                ->visibility('private')->acceptedFileTypes(['application/zip', 'application/x-zip-compressed'])->maxSize(20480)
                ->required()->hiddenOn('edit')
                ->helperText('Buat dengan scripts/rilis-ekstensi.py agar paket bebas kunci/token.'),
            Select::make('status')->options(ExtensionRelease::STATUSES)->default('latest')->required()
                ->helperText('Hanya satu rilis "Terbaru". Rilis "Ditarik" tidak bisa diunduh.'),
            Textarea::make('changelog')->label('Changelog')->rows(5)->helperText('Markdown sederhana.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount('downloads'))
            ->defaultSort('released_at', 'desc')
            ->columns([
                TextColumn::make('version')->label('Versi')->fontFamily('mono')->sortable(),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ExtensionRelease::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['latest' => 'success', 'available' => 'gray', 'revoked' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('size')->label('Ukuran')->formatStateUsing(fn ($state) => number_format($state / 1024, 0, ',', '.').' KB'),
                TextColumn::make('sha256')->label('SHA-256')->fontFamily('mono')->limit(16)->copyable()->toggleable(),
                TextColumn::make('downloads_count')->label('Unduhan')->numeric()->sortable(),
                TextColumn::make('released_at')->label('Rilis')->date('d M Y')->sortable(),
            ])
            ->recordActions([EditAction::make()])
            ->emptyStateHeading('Belum ada rilis')
            ->emptyStateDescription('Unggah zip ekstensi. Kontributor melihat rilis "Terbaru" di halaman Ekstensi & Panduan.');
    }

    public static function getRelations(): array
    {
        return [RelationManagers\DownloadsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListExtensionReleases::route('/'),
            'create' => Pages\CreateExtensionRelease::route('/create'),
            'edit' => Pages\EditExtensionRelease::route('/{record}/edit'),
        ];
    }
}

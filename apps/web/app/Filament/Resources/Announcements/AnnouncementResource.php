<?php

namespace App\Filament\Resources\Announcements;

use App\Models\Announcement;
use App\Models\Course;
use App\Models\Program;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.10 komponen 5: Manajemen → Pengumuman. Hanya admin; tiap simpan/hapus tercatat di audit log. */
class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $navigationLabel = 'Pengumuman';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $modelLabel = 'pengumuman';

    protected static ?string $pluralModelLabel = 'pengumuman';

    protected static ?string $slug = 'pengumuman';

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canEdit(Model $record): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canDelete(Model $record): bool { return auth()->user()?->isAdmin() ?? false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('title')->label('Judul')->required()->maxLength(120),
            Textarea::make('body')->label('Isi singkat')->required()->maxLength(500)->rows(3)
                ->helperText('Tanpa data pribadi, teks soal, atau teks modul.'),
            TextInput::make('url')->label('Tautan (opsional)')->maxLength(255)
                ->regex('#^(/[^\s]*|https://[^\s]+)$#')->helperText('Jalur di situs ini (mis. /mata-kuliah) atau alamat https.'),
            Select::make('segment.type')->label('Penerima')->options(Announcement::SEGMENTS)->default('all')->required()->live(),
            Select::make('segment.roles')->label('Peran')->multiple()->options(['mahasiswa' => 'Mahasiswa', 'penyusun' => 'Kontributor', 'admin' => 'Admin'])
                ->visible(fn (Get $get) => $get('segment.type') === 'role')->required(fn (Get $get) => $get('segment.type') === 'role')->live(),
            Select::make('segment.ids')->label(fn (Get $get) => $get('segment.type') === 'course' ? 'Mata kuliah' : 'Program studi')->multiple()->searchable()
                ->options(fn (Get $get) => $get('segment.type') === 'course'
                    ? Course::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} · {$c->name}"])->all()
                    : Program::orderBy('name')->pluck('name', 'id')->all())
                ->visible(fn (Get $get) => in_array($get('segment.type'), ['program', 'course'], true))
                ->required(fn (Get $get) => in_array($get('segment.type'), ['program', 'course'], true))->live(),
            Placeholder::make('preview')->label('Perkiraan penerima')
                ->content(fn (Get $get) => number_format(Announcement::audience(['type' => $get('segment.type') ?: 'all', 'roles' => (array) $get('segment.roles'), 'ids' => (array) $get('segment.ids')])->count(), 0, ',', '.').' pengguna'),
            Select::make('priority')->label('Prioritas')->options(['info' => 'Info (lonceng saja)', 'penting' => 'Penting (juga banner di beranda)'])->default('info')->required(),
            DateTimePicker::make('starts_at')->label('Mulai tayang')->seconds(false)->helperText('Kosong: langsung tayang.'),
            DateTimePicker::make('ends_at')->label('Berakhir')->seconds(false)->after('starts_at')->helperText('Kosong: tayang sampai dihapus.'),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'reads as read_count' => fn ($r) => $r->whereNotNull('read_at'),
                'reads as dismissed_count' => fn ($r) => $r->whereNotNull('dismissed_at'),
            ]))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('title')->label('Judul')->wrap()->searchable(),
                TextColumn::make('segment')->label('Penerima')->formatStateUsing(fn ($state, Announcement $record) => Announcement::SEGMENTS[$record->segment['type'] ?? 'all'] ?? '-'),
                TextColumn::make('audience')->label('Sasaran')->state(fn (Announcement $record) => Announcement::audience($record->segment ?? [])->count())->numeric(),
                TextColumn::make('read_count')->label('Dibaca')->numeric(),
                TextColumn::make('dismissed_count')->label('Ditutup')->numeric(),
                TextColumn::make('priority')->label('Prioritas')->badge()->color(fn ($state) => $state === 'penting' ? 'warning' : 'gray'),
                TextColumn::make('starts_at')->label('Tayang')->state(fn (Announcement $record) => $record->starts_at?->format('d M Y H:i') ?? 'Langsung'),
                TextColumn::make('ends_at')->label('Berakhir')->state(fn (Announcement $record) => $record->ends_at?->format('d M Y H:i') ?? 'Tanpa batas'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()->after(fn (Announcement $record) => self::audit('dihapus', $record))])
            ->emptyStateHeading('Belum ada pengumuman')
            ->emptyStateDescription('Pengumuman tampil di lonceng pengguna sesuai segmen, tanpa email.');
    }

    public static function audit(string $what, Announcement $a): void
    {
        $u = auth()->user();
        \App\Models\QuestionAudit::create(['user_id' => $u?->id, 'user_name' => $u?->name ?? 'sistem', 'action' => 'pengumuman',
            'changes' => ['pengumuman' => [null, $a->title], 'segmen' => [null, $a->segment]], 'note' => "Pengumuman $what: ".mb_strimwidth($a->title, 0, 200)]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAnnouncements::route('/'),
            'create' => Pages\CreateAnnouncement::route('/create'),
            'edit' => Pages\EditAnnouncement::route('/{record}/edit'),
        ];
    }
}

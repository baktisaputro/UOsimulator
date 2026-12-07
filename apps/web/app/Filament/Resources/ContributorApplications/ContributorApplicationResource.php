<?php

namespace App\Filament\Resources\ContributorApplications;

use App\Models\ContributorApplication;
use App\Models\Course;
use App\Models\Program;
use App\Support\Contributor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.5: Manajemen → Permohonan Kontributor (menunggu → disetujui / ditolak / daftar tunggu; dicabut). */
class ContributorApplicationResource extends Resource
{
    protected static ?string $navigationLabel = 'Permohonan Kontributor';

    protected static ?string $model = ContributorApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|\UnitEnum|null $navigationGroup = 'Kontributor';

    protected static ?string $modelLabel = 'permohonan kontributor';

    protected static ?string $pluralModelLabel = 'permohonan kontributor';

    protected static ?string $slug = 'permohonan-kontributor';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = ContributorApplication::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Menunggu keputusan';
    }

    /** Aksi keputusan, dipakai di baris tabel dan di halaman detail. */
    public static function decisionActions(): array
    {
        $open = fn ($record) => in_array($record->status, ['pending', 'waitlisted'], true);

        return [
            Action::make('approve')->label('Setujui')->icon('heroicon-o-check')->color('success')->visible($open)
                ->fillForm(fn ($record) => ['course_ids' => $record->courses()->pluck('courses.id')->all()])
                ->schema([
                    CheckboxList::make('course_ids')->label('MK yang boleh disusun')->required()->columns(2)->searchable()
                        ->helperText('Diisikan dari usulan pemohon. Kontributor hanya bisa menyusun soal untuk MK yang dicentang.')
                        ->options(fn () => Course::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} · {$c->name}"])->all()),
                    Textarea::make('note')->label('Catatan (opsional)')->rows(2),
                ])
                ->action(function ($record, array $data) {
                    Contributor::approve($record, $data['course_ids'], auth()->user(), $data['note'] ?? null);
                    Notification::make()->title("{$record->full_name} kini kontributor")->success()->send();
                }),
            Action::make('waitlist')->label('Daftar tunggu')->icon('heroicon-o-clock')->color('info')
                ->visible(fn ($record) => $record->status === 'pending')
                ->schema([Textarea::make('note')->label('Catatan (opsional, terlihat oleh pemohon)')->rows(2)])
                ->action(function ($record, array $data) {
                    Contributor::waitlist($record, auth()->user(), $data['note'] ?? null);
                    Notification::make()->title('Dimasukkan ke daftar tunggu')->success()->send();
                }),
            Action::make('reject')->label('Tolak')->icon('heroicon-o-x-mark')->color('danger')->visible($open)
                ->schema([Textarea::make('note')->label('Alasan (wajib, terlihat oleh pemohon)')->required()->rows(3)])
                ->action(function ($record, array $data) {
                    Contributor::reject($record, auth()->user(), $data['note']);
                    Notification::make()->title('Permohonan ditolak')->warning()->send();
                }),
            Action::make('invite')->label('Undang')->icon('heroicon-o-envelope')->color('gray')
                ->visible(fn ($record) => $record->status === 'waitlisted')
                ->disabled(fn ($record) => ! $record->canBeInvited())
                ->tooltip(fn ($record) => $record->canBeInvited() ? null : 'Pemohon tidak mengizinkan dihubungi lagi (atau kontaknya sudah dihapus).')
                ->fillForm(['message' => 'Kami sedang membutuhkan kontributor untuk mata kuliah Anda. Balas atau buka halaman Kontribusi bila Anda masih berminat.'])
                ->schema([Textarea::make('message')->label('Pesan')->required()->rows(3)])
                ->action(function ($record, array $data) {
                    Contributor::invite($record, auth()->user(), $data['message']);
                    Notification::make()->title('Undangan terkirim')->success()->send();
                }),
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pemohon')->columns(2)->schema([
                TextEntry::make('full_name')->label('Nama lengkap'),
                TextEntry::make('user.email')->label('Email akun'),
                TextEntry::make('program')->label('Program studi')->state(fn ($record) => $record->programLabel()),
                TextEntry::make('semester'),
                TextEntry::make('contact_email')->label('Email kontak')->placeholder(fn ($record) => $record->contact_purged_at ? 'dihapus (retensi)' : '—')->copyable(),
                TextEntry::make('whatsapp')->label('WhatsApp')->placeholder(fn ($record) => $record->contact_purged_at ? 'dihapus (retensi)' : '—')
                    ->url(fn ($record) => $record->whatsapp ? 'https://wa.me/'.ltrim($record->whatsapp, '+') : null, true),
                IconEntry::make('allow_recontact')->label('Izin dihubungi lagi')->boolean(),
                TextEntry::make('recontact_consented_at')->label('Izin diberikan')->dateTime('d M Y H:i')->placeholder('—'),
            ]),
            Section::make('Usulan & persetujuan')->columns(2)->schema([
                TextEntry::make('courses.code')->label('MK diusulkan')->badge()->placeholder('Tidak ada')->columnSpanFull(),
                TextEntry::make('terms_version')->label('Versi S&K'),
                TextEntry::make('agreement_version')->label('Versi Perjanjian'),
                TextEntry::make('accepted_at')->label('Disetujui pemohon')->dateTime('d M Y H:i'),
                TextEntry::make('created_at')->label('Diajukan')->dateTime('d M Y H:i'),
            ]),
            Section::make('Keputusan')->columns(2)->schema([
                TextEntry::make('status')->badge()->formatStateUsing(fn ($state) => ContributorApplication::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ContributorApplication::COLORS[$state] ?? 'gray'),
                TextEntry::make('reviewer.name')->label('Peninjau')->placeholder('—'),
                TextEntry::make('reviewed_at')->label('Diputuskan')->dateTime('d M Y H:i')->placeholder('—'),
                TextEntry::make('review_note')->label('Catatan')->placeholder('—'),
                TextEntry::make('user.contributorCourses.code')->label('MK yang boleh disusun saat ini')->badge()->placeholder('—')->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'program', 'courses']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')->label('Pemohon')->description(fn ($record) => $record->user?->email)->searchable(),
                TextColumn::make('program')->label('Program studi')->state(fn ($record) => $record->programLabel())
                    ->description(fn ($record) => 'Semester '.$record->semester)->wrap(),
                TextColumn::make('courses.code')->label('MK diusulkan')->badge()->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ContributorApplication::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ContributorApplication::COLORS[$state] ?? 'gray'),
                IconColumn::make('allow_recontact')->label('Izin kontak')->boolean(),
                TextColumn::make('created_at')->label('Diajukan')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(ContributorApplication::STATUSES)->default('pending'),
                SelectFilter::make('program_id')->label('Program studi')->options(fn () => Program::orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('course')->label('MK diusulkan')
                    ->options(fn () => Course::orderBy('code')->pluck('code', 'id')->all())
                    ->query(fn ($query, array $data) => $data['value'] ? $query->whereHas('courses', fn ($q) => $q->whereKey($data['value'])) : $query),
                TernaryFilter::make('allow_recontact')->label('Izin dihubungi lagi'),
            ])
            ->recordActions([ViewAction::make()->label('Detail'), ...self::decisionActions()])
            ->emptyStateHeading('Tidak ada permohonan')
            ->emptyStateDescription('Permohonan muncul saat pengguna mengisi formulir di halaman Kontribusi.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListContributorApplications::route('/'),
            'view' => Pages\ViewContributorApplication::route('/{record}'),
        ];
    }
}

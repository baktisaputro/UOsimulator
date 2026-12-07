<?php

namespace App\Filament\Resources\ContributorApplications;

use App\Models\ContributorApplication;
use App\Models\Course;
use App\Support\Contributor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.5: Manajemen → Permohonan Kontributor (diajukan → disetujui / ditolak). */
class ContributorApplicationResource extends Resource
{
    protected static ?string $model = ContributorApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $modelLabel = 'permohonan kontributor';

    protected static ?string $pluralModelLabel = 'permohonan kontributor';

    protected static ?string $slug = 'permohonan-kontributor';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = ContributorApplication::where('status', 'submitted')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'reviewer']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Pemohon')->description(fn ($record) => $record->user?->email)->searchable(),
                TextColumn::make('course_ids')->label('MK diajukan')->wrap()
                    ->formatStateUsing(fn ($record) => $record->courses()->pluck('code')->join(', ')),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ContributorApplication::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['submitted' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('statement_version')->label('Versi syarat')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('review_note')->label('Catatan')->limit(50)->toggleable(),
                TextColumn::make('reviewer.name')->label('Peninjau')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')->label('Diajukan')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(ContributorApplication::STATUSES)->default('submitted')])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon('heroicon-o-check')->color('success')
                    ->visible(fn ($record) => $record->status === 'submitted')
                    ->fillForm(fn ($record) => ['course_ids' => $record->course_ids])
                    ->schema([
                        CheckboxList::make('course_ids')->label('MK yang disetujui')->required()->columns(2)
                            ->options(fn () => Course::orderBy('code')->get()->mapWithKeys(fn ($c) => [$c->id => "{$c->code} · {$c->name}"])->all()),
                        Textarea::make('note')->label('Catatan (opsional)')->rows(2),
                    ])
                    ->modalDescription('Pemohon mendapat peran Kontributor dan hanya bisa menyusun soal untuk MK yang dicentang.')
                    ->action(function ($record, array $data) {
                        Contributor::approve($record, $data['course_ids'], auth()->user(), $data['note'] ?? null);
                        Notification::make()->title("{$record->user->name} kini kontributor")->success()->send();
                    }),
                Action::make('reject')->label('Tolak')->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn ($record) => $record->status === 'submitted')
                    ->schema([Textarea::make('note')->label('Alasan (terlihat oleh pemohon)')->required()->rows(3)])
                    ->action(function ($record, array $data) {
                        Contributor::reject($record, auth()->user(), $data['note']);
                        Notification::make()->title('Permohonan ditolak')->warning()->send();
                    }),
            ])
            ->emptyStateHeading('Tidak ada permohonan')
            ->emptyStateDescription('Permohonan muncul saat mahasiswa mendaftar di halaman Kontribusi.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListContributorApplications::route('/')];
    }
}

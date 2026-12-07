<?php

namespace App\Filament\Resources\ScopeRequests;

use App\Models\ContributorScopeRequest;
use App\Support\Contributor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.5: permintaan tambahan cakupan MK dari kontributor (lewat papan peluang). */
class ScopeRequestResource extends Resource
{
    protected static ?string $navigationLabel = 'Permintaan Tambah MK';

    protected static ?string $model = ContributorScopeRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPlusCircle;

    protected static string|\UnitEnum|null $navigationGroup = 'Kontributor';

    protected static ?string $modelLabel = 'permintaan tambah MK';

    protected static ?string $pluralModelLabel = 'permintaan tambah MK';

    protected static ?string $slug = 'permintaan-cakupan';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function getNavigationBadge(): ?string
    {
        $n = ContributorScopeRequest::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'course']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Kontributor')->description(fn ($record) => $record->user?->email),
                TextColumn::make('course.code')->label('MK')->description(fn ($record) => $record->course?->name),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => ContributorScopeRequest::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['pending' => 'warning', 'approved' => 'success', 'rejected' => 'danger'][$state] ?? 'gray'),
                TextColumn::make('review_note')->label('Catatan')->limit(40)->placeholder('—'),
                TextColumn::make('created_at')->label('Diajukan')->since()->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(ContributorScopeRequest::STATUSES)->default('pending')])
            ->recordActions([
                Action::make('approve')->label('Setujui')->icon('heroicon-o-check')->color('success')
                    ->visible(fn ($record) => $record->status === 'pending')->requiresConfirmation()
                    ->action(function ($record) {
                        Contributor::decideScope($record, true, auth()->user());
                        Notification::make()->title('MK ditambahkan ke daftar yang boleh disusun')->success()->send();
                    }),
                Action::make('reject')->label('Tolak')->icon('heroicon-o-x-mark')->color('danger')
                    ->visible(fn ($record) => $record->status === 'pending')
                    ->schema([Textarea::make('note')->label('Alasan')->required()->rows(2)])
                    ->action(function ($record, array $data) {
                        Contributor::decideScope($record, false, auth()->user(), $data['note']);
                        Notification::make()->title('Permintaan ditolak')->warning()->send();
                    }),
            ])
            ->emptyStateHeading('Tidak ada Permintaan Tambah MK');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListScopeRequests::route('/')];
    }
}

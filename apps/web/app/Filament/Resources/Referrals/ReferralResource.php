<?php

namespace App\Filament\Resources\Referrals;

use App\Models\Referral;
use App\Support\Referrals;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.8: daftar atribusi undangan (siapa mengundang siapa, lewat kode apa). Hanya admin. */
class ReferralResource extends Resource
{
    protected static ?string $model = Referral::class;

    protected static ?string $navigationLabel = 'Pendaftar lewat undangan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $modelLabel = 'pendaftar lewat undangan';

    protected static ?string $pluralModelLabel = 'pendaftar lewat undangan';

    protected static ?string $slug = 'afiliasi-atribusi';

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['invitee', 'inviter', 'code']))
            ->defaultSort('attributed_at', 'desc')
            ->columns([
                TextColumn::make('attributed_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('invitee.email')->label('Akun diundang')->searchable(),
                TextColumn::make('inviter.email')->label('Pengundang')->searchable()->state(fn (Referral $r) => $r->inviter?->email ?? ($r->code?->label ? 'Kampanye: '.$r->code->label : '-')),
                TextColumn::make('code.code')->label('Kode')->fontFamily('mono')->searchable(),
                TextColumn::make('attributed_via')->label('Sumber')->formatStateUsing(fn ($state) => Referral::VIA[$state] ?? $state),
                TextColumn::make('status')->label('Status')->badge()->formatStateUsing(fn ($state) => $state === 'void' ? 'Dibatalkan' : 'Aktif')->color(fn ($state) => $state === 'void' ? 'danger' : 'success')
                    ->tooltip(fn (Referral $r) => $r->void_reason),
            ])
            ->filters([
                SelectFilter::make('code_id')->label('Kode')->relationship('code', 'code')->searchable(),
                SelectFilter::make('attributed_via')->label('Sumber')->options(Referral::VIA),
                SelectFilter::make('status')->options(['active' => 'Aktif', 'void' => 'Dibatalkan']),
                Filter::make('tanggal')->schema([DatePicker::make('from')->label('Dari'), DatePicker::make('to')->label('Sampai')])
                    ->query(fn (Builder $query, array $data) => $query->when($data['from'] ?? null, fn ($q, $v) => $q->whereDate('attributed_at', '>=', $v))
                        ->when($data['to'] ?? null, fn ($q, $v) => $q->whereDate('attributed_at', '<=', $v))),
            ])
            ->recordActions([
                Action::make('void')->label('Batalkan undangan ini')->icon('heroicon-o-x-circle')->color('danger')
                    ->visible(fn (Referral $r) => $r->status === 'active')
                    ->schema([Textarea::make('reason')->label('Alasan (wajib, tercatat di audit log)')->required()->minLength(5)->maxLength(255)])
                    ->action(function (Referral $r, array $data) {
                        Referrals::void($r, $data['reason'], auth()->user());
                        Notification::make()->title('Undangan dibatalkan')->success()->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada pendaftar lewat undangan')
            ->emptyStateDescription('Tercatat saat seseorang mendaftar lewat kode atau tautan undangan.');
    }

    public static function getPages(): array
    {
        return ['index' => Pages\ListReferrals::route('/')];
    }
}

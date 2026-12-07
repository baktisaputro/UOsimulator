<?php

namespace App\Filament\Resources\ReferralCodes;

use App\Models\ReferralCode;
use App\Models\User;
use App\Support\Referrals;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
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

/** PRD §4.8: Manajemen → Afiliasi (kode). Laporan per kode: pendaftar, terverifikasi, aktif (≥1 sesi selesai). */
class ReferralCodeResource extends Resource
{
    protected static ?string $model = ReferralCode::class;

    protected static ?string $navigationLabel = 'Afiliasi: Kode';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $modelLabel = 'kode undangan';

    protected static ?string $pluralModelLabel = 'kode undangan';

    protected static ?string $slug = 'afiliasi-kode';

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canCreate(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canEdit(Model $record): bool { return (auth()->user()?->isAdmin() ?? false) && $record->type === 'campaign'; }
    public static function canDelete(Model $record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('label')->label('Nama kampanye')->required()->maxLength(120)->helperText('Mis. "Komunitas UT Pokjar Bandung". Ditampilkan ke pendaftar di profilnya.'),
            TextInput::make('source_note')->label('Label sumber')->maxLength(255)->helperText('Catatan internal, mis. grup Telegram, kampus, acara.'),
            Select::make('user_id')->label('Pemilik mitra (opsional)')->searchable()
                ->getSearchResultsUsing(fn (string $search) => User::where('email', 'like', "%$search%")->orWhere('name', 'like', "%$search%")->limit(20)->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->name} · {$u->email}"])->all())
                ->getOptionLabelUsing(fn ($value) => ($u = User::find($value)) ? "{$u->name} · {$u->email}" : null),
            TextInput::make('max_uses')->label('Batas penggunaan')->integer()->minValue(1)->helperText('Kosong: tanpa batas.'),
            DateTimePicker::make('expires_at')->label('Berlaku sampai')->seconds(false)->helperText('Kosong: tanpa batas waktu.'),
            Toggle::make('active')->label('Aktif')->default(true),
        ])->columns(1);
    }

    /** Kueri laporan per kode (dipakai tabel dan CSV). */
    public static function report(): Builder
    {
        return ReferralCode::query()->with('owner')->withCount([
            'referrals as signups' => fn ($q) => $q->where('status', 'active'),
            'referrals as verified' => fn ($q) => $q->where('status', 'active')->whereHas('invitee', fn ($u) => $u->whereNotNull('email_verified_at')),
            'referrals as active_users' => fn ($q) => $q->where('status', 'active')->whereHas('invitee.attempts'),
        ]);
    }

    public static function table(Table $table): Table
    {
        $sus = Referrals::suspiciousCodeIds();

        return $table
            ->query(self::report())
            ->defaultSort('signups', 'desc')
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable()->copyable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => $state === 'campaign' ? 'Kampanye' : 'Personal')->color(fn ($state) => $state === 'campaign' ? 'info' : 'gray'),
                TextColumn::make('label')->label('Kampanye / pemilik')->state(fn (ReferralCode $r) => $r->label ?: ($r->owner ? "{$r->owner->name} · {$r->owner->email}" : '-'))->wrap()
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('label', 'like', "%$search%")->orWhereHas('owner', fn ($u) => $u->where('email', 'like', "%$search%")->orWhere('name', 'like', "%$search%"))),
                TextColumn::make('signups')->label('Pendaftar')->numeric()->sortable(),
                TextColumn::make('verified')->label('Terverifikasi')->numeric()->sortable(),
                TextColumn::make('active_users')->label('Aktif (≥1 sesi)')->numeric()->sortable(),
                TextColumn::make('flag')->label('Tanda')->state(fn (ReferralCode $r) => in_array($r->id, $sus, true) ? 'Perlu ditinjau' : '')
                    ->badge()->color('danger')->tooltip('Pendaftaran dalam satu jam melewati ambang ('.config('afiliasi.suspicious_per_hour').'). Hanya penanda, tidak memblokir.'),
                IconColumn::make('active')->label('Aktif')->boolean(),
                TextColumn::make('expires_at')->label('Berlaku sampai')->state(fn (ReferralCode $r) => $r->expires_at?->format('d M Y') ?? 'Tanpa batas')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Jenis')->options(['personal' => 'Personal', 'campaign' => 'Kampanye']),
                SelectFilter::make('active')->label('Status')->options(['1' => 'Aktif', '0' => 'Nonaktif']),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('toggle')->label(fn (ReferralCode $r) => $r->active ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (ReferralCode $r) => $r->active ? 'heroicon-o-pause' : 'heroicon-o-play')->color(fn (ReferralCode $r) => $r->active ? 'danger' : 'success')
                    ->requiresConfirmation()->modalDescription('Pendaftar yang sudah tercatat tidak berubah; kode tidak bisa dipakai lagi selama nonaktif.')
                    ->action(function (ReferralCode $r) {
                        $r->update(['active' => ! $r->active]);
                        Referrals::audit(auth()->user(), ($r->active ? 'Kode diaktifkan: ' : 'Kode dinonaktifkan: ').$r->code);
                    }),
            ])
            ->emptyStateHeading('Belum ada kode')
            ->emptyStateDescription('Kode personal dibuat otomatis saat pengguna membuka halaman Undang teman. Buat kode kampanye untuk komunitas atau kampus.');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListReferralCodes::route('/'),
            'create' => Pages\CreateReferralCode::route('/create'),
            'edit' => Pages\EditReferralCode::route('/{record}/edit'),
        ];
    }
}

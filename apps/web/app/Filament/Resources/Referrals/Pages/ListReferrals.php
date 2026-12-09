<?php

namespace App\Filament\Resources\Referrals\Pages;

use App\Filament\Resources\Referrals\ReferralResource;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use App\Support\Csv;
use App\Support\Referrals;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListReferrals extends ListRecords
{
    protected static string $resource = ReferralResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('assign')->label('Lekatkan / pindahkan pengundang')->icon('heroicon-o-link')
                ->schema([
                    TextInput::make('email')->label('Email akun diundang')->email()->required()->exists('users', 'email'),
                    TextInput::make('code')->label('Kode undangan')->required()->maxLength(32)
                        ->rule(fn () => fn ($attr, $v, $fail) => ReferralCode::where('code', Referrals::normalize($v))->exists() ? null : $fail('Kode tidak ditemukan.')),
                    Textarea::make('reason')->label('Alasan (wajib, tercatat di audit log)')->required()->minLength(5)->maxLength(200),
                ])
                ->action(function (array $data) {
                    try {
                        Referrals::adminAssign(User::where('email', $data['email'])->firstOrFail(), ReferralCode::where('code', Referrals::normalize($data['code']))->firstOrFail(), $data['reason'], auth()->user());
                        Notification::make()->title('Undangan disimpan')->success()->send();
                    } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
                        Notification::make()->title('Ditolak')->body($e->getMessage() ?: 'Data tidak valid.')->danger()->send();
                    }
                }),
            Action::make('csv')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => Csv::download('uo-pendaftar-undangan-'.now()->toDateString().'.csv',
                    ['Waktu', 'Akun diundang', 'Pengundang', 'Kode', 'Kampanye', 'Sumber', 'Status', 'Alasan batal'],
                    Referral::with(['invitee', 'inviter', 'code'])->orderByDesc('attributed_at')->get()->map(fn ($r) => [
                        $r->attributed_at?->toDateTimeString(), $r->invitee?->email, $r->inviter?->email, $r->code?->code, $r->code?->label,
                        $r->attributed_via, $r->status, $r->void_reason,
                    ]))),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Siapa mengundang siapa. Satu akun hanya punya satu pengundang; pengundang sendiri hanya melihat jumlahnya.';
    }
}

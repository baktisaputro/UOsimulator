<?php

namespace App\Filament\Resources\ReferralCodes\Pages;

use App\Filament\Resources\ReferralCodes\ReferralCodeResource;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReferralCodes extends ListRecords
{
    protected static string $resource = ReferralCodeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Kode kampanye baru'),
            Action::make('csv')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => Csv::download('uo-afiliasi-kode-'.now()->toDateString().'.csv',
                    ['Kode', 'Jenis', 'Kampanye', 'Sumber', 'Pemilik', 'Pendaftar', 'Terverifikasi', 'Aktif (>=1 sesi)', 'Status', 'Berlaku sampai'],
                    ReferralCodeResource::report()->get()->map(fn ($r) => [
                        $r->code, $r->type, $r->label, $r->source_note, $r->owner?->email, $r->signups, $r->verified, $r->active_users,
                        $r->active ? 'aktif' : 'nonaktif', $r->expires_at?->toDateString(),
                    ]))),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Kode undangan dan jumlah pendaftarnya. Undangan hanya dicatat dan belum memberi manfaat apa pun.';
    }
}

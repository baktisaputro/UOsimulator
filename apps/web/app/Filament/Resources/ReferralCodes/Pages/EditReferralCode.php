<?php

namespace App\Filament\Resources\ReferralCodes\Pages;

use App\Filament\Resources\ReferralCodes\ReferralCodeResource;
use App\Support\Referrals;
use Filament\Resources\Pages\EditRecord;

class EditReferralCode extends EditRecord
{
    protected static string $resource = ReferralCodeResource::class;

    protected function afterSave(): void
    {
        Referrals::audit(auth()->user(), "Kode kampanye diubah: {$this->record->code} ({$this->record->label})");
    }
}

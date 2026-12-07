<?php

namespace App\Filament\Resources\ReferralCodes\Pages;

use App\Filament\Resources\ReferralCodes\ReferralCodeResource;
use App\Support\Referrals;
use Filament\Resources\Pages\CreateRecord;

class CreateReferralCode extends CreateRecord
{
    protected static string $resource = ReferralCodeResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['code' => Referrals::campaignCode(), 'type' => 'campaign', 'created_by' => auth()->id()];
    }

    protected function afterCreate(): void
    {
        Referrals::audit(auth()->user(), "Kode kampanye dibuat: {$this->record->code} ({$this->record->label})");
    }
}

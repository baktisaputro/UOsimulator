<?php

namespace App\Filament\Resources\ExtensionReleases\Pages;

use App\Filament\Resources\ExtensionReleases\ExtensionReleaseResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListExtensionReleases extends ListRecords
{
    protected static string $resource = ExtensionReleaseResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Rilis baru')];
    }

    public function getSubheading(): ?string
    {
        return 'Versi Ekstensi Chrome yang bisa diunduh kontributor. Rilis baru terbit otomatis saat deploy.';
    }
}

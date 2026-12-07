<?php

namespace App\Filament\Resources\ScopeRequests\Pages;

use App\Filament\Resources\ScopeRequests\ScopeRequestResource;
use Filament\Resources\Pages\ListRecords;

class ListScopeRequests extends ListRecords
{
    protected static string $resource = ScopeRequestResource::class;

    public function getSubheading(): ?string
    {
        return 'Kontributor yang meminta izin menyusun soal untuk MK di luar MK yang boleh ia susun.';
    }
}

<?php

namespace App\Filament\Resources\Audits\Pages;

use App\Filament\Resources\Audits\AuditResource;
use Filament\Resources\Pages\ListRecords;

class ListAudits extends ListRecords
{
    protected static string $resource = AuditResource::class;

    public function getSubheading(): ?string
    {
        return 'Catatan siapa mengubah apa dan kapan, untuk ditelusuri bila ada masalah.';
    }
}

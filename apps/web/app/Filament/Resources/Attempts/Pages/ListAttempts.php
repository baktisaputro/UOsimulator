<?php

namespace App\Filament\Resources\Attempts\Pages;

use App\Filament\Resources\Attempts\AttemptResource;
use Filament\Resources\Pages\ListRecords;

class ListAttempts extends ListRecords
{
    protected static string $resource = AttemptResource::class;

    public function getSubheading(): ?string
    {
        return 'Setiap simulasi yang sudah diselesaikan mahasiswa, untuk melihat nilai dan pola belajar.';
    }
}

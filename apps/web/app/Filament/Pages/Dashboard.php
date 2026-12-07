<?php

namespace App\Filament\Pages;

use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Dasbor manajemen';

    protected static ?string $navigationLabel = 'Dasbor';

    public function getColumns(): int|array
    {
        return 1;
    }

    public function getSubheading(): ?string
    {
        return 'Ringkasan pemakaian simulator dan hal yang perlu Anda tindak lanjuti.';
    }
}

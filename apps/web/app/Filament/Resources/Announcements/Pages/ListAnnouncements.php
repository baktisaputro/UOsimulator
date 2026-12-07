<?php

namespace App\Filament\Resources\Announcements\Pages;

use App\Filament\Resources\Announcements\AnnouncementResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAnnouncements extends ListRecords
{
    protected static string $resource = AnnouncementResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Pengumuman baru')];
    }

    public function getSubheading(): ?string
    {
        return 'Kabar untuk pengguna, tampil di lonceng dan halaman Pemberitahuan. Prioritas penting juga tampil sebagai banner di beranda simulator (tidak saat ujian).';
    }
}

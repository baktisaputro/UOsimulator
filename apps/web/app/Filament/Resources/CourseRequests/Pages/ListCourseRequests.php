<?php

namespace App\Filament\Resources\CourseRequests\Pages;

use App\Filament\Resources\CourseRequests\CourseRequestResource;
use App\Support\Csv;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListCourseRequests extends ListRecords
{
    protected static string $resource = CourseRequestResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => Csv::download('uo-permintaan-bank-soal-'.now()->toDateString().'.csv',
                    ['Program studi', 'Fakultas', 'Kode MK', 'Nama MK', 'Jumlah peminta', 'Terakhir'],
                    CourseRequestResource::aggregated()->orderByDesc('total')->get()->map(fn ($r) => [
                        $r->program?->name, $r->program?->faculty, $r->course?->code ?? '(seluruh prodi)', $r->course?->name, $r->total, $r->last_at,
                    ]))),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'MK atau program studi yang diminta mahasiswa karena bank soalnya belum ada.';
    }
}

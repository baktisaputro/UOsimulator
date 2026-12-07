<?php

namespace App\Filament\Pages;

use App\Support\Csv;
use App\Support\Opportunities;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/** PRD §4.5: laporan "Permintaan vs Pasokan" per MK (dan prodi tanpa bank soal). */
class Supply extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedScale;

    protected static string|\UnitEnum|null $navigationGroup = 'Manajemen';

    protected static ?string $navigationLabel = 'Permintaan vs Pasokan';

    protected static ?string $title = 'Permintaan vs Pasokan';

    protected static ?string $slug = 'permintaan-pasokan';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.supply';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function getViewData(): array
    {
        $rows = Opportunities::supply()->sortBy([fn ($a, $b) => $b->gap <=> $a->gap, fn ($a, $b) => $b->requests <=> $a->requests])->values();

        return ['rows' => $rows, 'programs' => Opportunities::programsWithoutBank(), 'threshold' => Opportunities::threshold()];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('csv')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => Csv::download('uo-permintaan-vs-pasokan-'.now()->toDateString().'.csv',
                    ['Kode MK', 'Nama MK', 'Prodi peminta', 'Permintaan', 'Kontributor disetujui', 'Daftar tunggu', 'Soal terbit', 'Target', 'Kesenjangan'],
                    Opportunities::supply()->map(fn ($r) => [$r->course->code, $r->course->name, $r->programs, $r->requests, $r->contributors, $r->waitlisted, $r->ready, $r->target, $r->gap ? 'ya' : ''])
                        ->concat(Opportunities::programsWithoutBank()->map(fn ($p) => ['(prodi)', $p->program->name, $p->program->name, $p->requests, '', '', 0, '', 'prodi tanpa bank soal'])))),
        ];
    }
}

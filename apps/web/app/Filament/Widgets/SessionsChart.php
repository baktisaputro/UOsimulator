<?php

namespace App\Filament\Widgets;

use App\Support\Reports;
use Filament\Widgets\ChartWidget;

class SessionsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Aktivitas simulasi';

    protected ?string $description = 'Jumlah simulasi per hari dan rata-rata nilainya';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '260px';

    public ?string $filter = '30';

    public static function canView(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    protected function getFilters(): ?array
    {
        return ['7' => '7 hari', '30' => '30 hari', '90' => '90 hari'];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getData(): array
    {
        $d = collect(Reports::lastDays((int) $this->filter)->daily());

        return [
            'labels' => $d->pluck('label')->all(),
            'datasets' => [
                ['type' => 'bar', 'label' => 'Simulasi', 'data' => $d->pluck('sessions')->all(), 'backgroundColor' => '#163f94', 'yAxisID' => 'y'],
                ['type' => 'line', 'label' => 'Rata-rata nilai', 'data' => $d->pluck('avg')->all(), 'borderColor' => '#e0a000', 'backgroundColor' => '#e0a000', 'spanGaps' => true, 'tension' => 0.3, 'yAxisID' => 'y1'],
            ],
        ];
    }

    protected function getOptions(): array
    {
        return [
            'scales' => [
                'y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0], 'title' => ['display' => true, 'text' => 'Simulasi']],
                'y1' => ['position' => 'right', 'min' => 0, 'max' => 100, 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'Nilai']],
            ],
        ];
    }
}

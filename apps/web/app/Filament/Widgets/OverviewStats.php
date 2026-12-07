<?php

namespace App\Filament\Widgets;

use App\Models\Question;
use App\Support\Reports;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OverviewStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected ?string $heading = 'Ringkasan 30 hari terakhir';

    protected int|array|null $columns = 4;

    protected function getStats(): array
    {
        $user = auth()->user();
        $q = [
            Stat::make('Soal terbit', Question::where('status', Question::PUBLISHED)->count())->icon('heroicon-o-check-badge'),
            Stat::make('Perlu ditinjau', Question::where('status', Question::REVIEW)->count())
                ->description('Menunggu keputusan admin')->color('warning')->icon('heroicon-o-clock')
                ->url(route('filament.admin.resources.questions.index', ['filters[status][value]' => 'review'])),
            Stat::make('Draf', Question::where('status', Question::DRAFT)->count())->icon('heroicon-o-pencil-square'),
        ];
        if (! $user->isAdmin()) {
            return [...$q, Stat::make('Draf saya', Question::where('author_id', $user->id)->where('status', Question::DRAFT)->count())];
        }

        $r = Reports::lastDays(30);
        $o = $r->overview();
        $daily = collect($r->daily());

        return [
            Stat::make('Mahasiswa', $o['students'])->description("+{$o['new_students']} baru dalam 30 hari")->descriptionIcon('heroicon-m-user-plus')->icon('heroicon-o-users'),
            Stat::make('Akun aktif', $o['active_students'])->description('mengerjakan minimal 1 simulasi')->icon('heroicon-o-bolt'),
            Stat::make('Simulasi', $o['sessions'])->chart($daily->pluck('sessions')->all())->color('primary')->icon('heroicon-o-play'),
            Stat::make('Rata-rata nilai', $o['avg_score'] ?? '–')
                ->description($o['pass_rate'] !== null ? "{$o['pass_rate']}% simulasi mencapai batas minimum MK" : 'belum ada simulasi')
                ->color($o['avg_score'] === null ? 'gray' : ($o['avg_score'] >= 60 ? 'success' : ($o['avg_score'] >= Reports::PASS ? 'warning' : 'danger')))
                ->icon('heroicon-o-chart-bar'),
            ...$q,
        ];
    }
}

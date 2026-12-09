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
            Stat::make('Akun mahasiswa', $o['students'])->description("+{$o['new_students']} baru dalam 30 hari")->descriptionIcon('heroicon-m-user-plus')->icon('heroicon-o-users'),
            Stat::make('Akun aktif', $o['active_students'])->description('mengerjakan minimal 1 simulasi')->icon('heroicon-o-bolt'),
            Stat::make('Simulasi', $o['sessions'])->chart($daily->pluck('sessions')->all())->color('primary')->icon('heroicon-o-play'),
            Stat::make('Rata-rata nilai', $o['avg_score'] ?? 'Belum ada')
                ->description($o['pass_rate'] !== null ? "{$o['pass_rate']}% simulasi mencapai batas minimum MK" : 'belum ada simulasi')
                ->color($o['avg_score'] === null ? 'gray' : ($o['avg_score'] >= 60 ? 'success' : ($o['avg_score'] >= Reports::PASS ? 'warning' : 'danger')))
                ->icon('heroicon-o-chart-bar'),
            $this->easeStat(),
            $this->sharingStat(),
            ...$q,
        ];
    }

    /** PRD §4.9 B2/B: akun yang ditandai dipakai bersama (angka agregat) dan efektivitas ajakan (30 hari). */
    private function sharingStat(): Stat
    {
        $ev = \Illuminate\Support\Facades\DB::table('invite_prompt_stats')->where('day', '>=', now()->subDays(30)->toDateString())
            ->selectRaw('event, sum(n) as n')->groupBy('event')->pluck('n', 'event');

        return Stat::make('Akun dipakai bersama', \App\Support\AccountSignals::flaggedCount())
            ->description('ditandai, hanya pesan ramah · ajakan 30 hari: '.(int) ($ev['tampil'] ?? 0).' tampil, '.((int) ($ev['bagikan'] ?? 0) + (int) ($ev['salin'] ?? 0)).' dibagikan')
            ->icon('heroicon-o-device-phone-mobile');
    }

    /** PRD §4.12 D/E: rata-rata jawaban "Seberapa mudah simulasi ini?" (anonim, 30 hari). */
    private function easeStat(): Stat
    {
        $rows = \App\Models\EaseRating::where('created_at', '>=', now()->subDays(30))
            ->selectRaw('score, count(*) as n')->groupBy('score')->pluck('n', 'score');
        $n = (int) $rows->sum();
        if ($n === 0) {
            return Stat::make('Kemudahan simulasi', 'Belum ada')->description('belum ada jawaban (skala 1 = sulit, 5 = mudah)')->icon('heroicon-o-face-smile');
        }
        $avg = round($rows->map(fn ($c, $s) => $c * $s)->sum() / $n, 1);
        $dist = collect(range(1, 5))->map(fn ($s) => (int) ($rows[$s] ?? 0));

        return Stat::make('Kemudahan simulasi', str_replace('.', ',', (string) $avg).' / 5')
            ->description("dari {$n} jawaban · 1 = sulit, 5 = mudah")
            ->chart($dist->all())->color($avg >= 4 ? 'success' : ($avg >= 3 ? 'warning' : 'danger'))
            ->icon('heroicon-o-face-smile');
    }
}

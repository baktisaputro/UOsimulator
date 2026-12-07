<?php

namespace App\Filament\Resources\Points\Pages;

use App\Filament\Resources\Points\PointResource;
use App\Models\PointEntry;
use App\Models\User;
use App\Support\Csv;
use App\Support\Points;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListPoints extends ListRecords
{
    protected static string $resource = PointResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('adjust')->label('Penyesuaian manual')->icon('heroicon-o-adjustments-horizontal')
                ->schema([
                    Select::make('user_id')->label('Kontributor')->required()->searchable()
                        ->options(fn () => User::whereIn('role', ['penyusun'])->orWhereIn('id', PointEntry::select('user_id'))
                            ->orderBy('name')->get()->mapWithKeys(fn ($u) => [$u->id => "{$u->name} · {$u->email}"])->all()),
                    TextInput::make('delta')->label('Poin (+/-)')->integer()->required()->notIn(['0'])->minValue(-100000)->maxValue(100000),
                    Textarea::make('note')->label('Alasan (wajib, tercatat di audit log)')->required()->minLength(5)->maxLength(255)->rows(3),
                ])
                ->action(function (array $data) {
                    $e = Points::adjust(User::findOrFail($data['user_id']), (int) $data['delta'], $data['note'], auth()->user());
                    Notification::make()->title('Penyesuaian tercatat ('.($e->delta > 0 ? '+' : '').$e->delta.')')->success()->send();
                }),
            Action::make('csv')->label('Ekspor CSV')->icon('heroicon-o-arrow-down-tray')->color('gray')
                ->action(fn () => Csv::download('uo-poin-kontributor-'.now()->toDateString().'.csv',
                    ['Nama', 'Email', 'Soal berpoin', 'Diperoleh', 'Dibatalkan', 'Penyesuaian', 'Tertunda', 'Tersedia', 'Terakhir'],
                    PointResource::summary()->get()->map(fn ($r) => [
                        $r->user?->name, $r->user?->email, $r->published_n, $r->earned, $r->cancelled, $r->adjusted, $r->pending, $r->available, $r->last_at,
                    ]))),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Catatan poin yang masuk dan dibatalkan untuk setiap kontributor.';
    }
}

<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\ContributorApplications\ContributorApplicationResource;
use App\Models\ContributorApplication;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Dasbor admin: permohonan kontributor yang menunggu keputusan (PRD §4.5). */
class PendingContributors extends TableWidget
{
    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return (auth()->user()?->isAdmin() ?? false) && ContributorApplication::where('status', 'pending')->exists();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Permohonan kontributor menunggu')
            ->query(ContributorApplication::query()->where('status', 'pending')->with(['user', 'program']))
            ->defaultSort('created_at')
            ->paginated([5])
            ->columns([
                TextColumn::make('full_name')->label('Pemohon')->description(fn ($record) => $record->user?->email),
                TextColumn::make('program')->label('Program studi')->state(fn ($record) => $record->programLabel().' · smt '.$record->semester),
                TextColumn::make('created_at')->label('Diajukan')->since(),
            ])
            ->recordActions([Action::make('open')->label('Tinjau')->url(fn ($record) => ContributorApplicationResource::getUrl('view', ['record' => $record]))]);
    }
}

<?php

namespace App\Filament\Resources\ExtensionReleases\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Siapa mengunduh versi ini (untuk menghubungi pemakai versi yang ditarik). */
class DownloadsRelationManager extends RelationManager
{
    protected static string $relationship = 'downloads';

    protected static ?string $title = 'Unduhan';

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('user.name')->label('Kontributor')->description(fn ($record) => $record->user?->email)->searchable(),
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
            ])
            ->emptyStateHeading('Belum diunduh');
    }
}

<?php

namespace App\Filament\Resources\Questions\RelationManagers;

use App\Filament\Support\AuditColumns;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;

/** Riwayat perubahan satu soal (hanya baca). */
class AuditsRelationManager extends RelationManager
{
    protected static string $relationship = 'audits';

    protected static ?string $title = 'Riwayat perubahan';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table->columns(AuditColumns::make(false))->defaultSort('created_at', 'desc')->paginated([10, 25]);
    }
}

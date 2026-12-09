<?php

namespace App\Filament\Support;

use App\Models\QuestionAudit;
use Filament\Tables\Columns\TextColumn;

/** Kolom bersama untuk tabel audit log (per soal & global). */
class AuditColumns
{
    public static function make(bool $withQuestion): array
    {
        return array_values(array_filter([
            TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable()
                ->description(fn (QuestionAudit $record) => $record->created_at?->diffForHumans()),
            $withQuestion ? TextColumn::make('ext_id')->label('Soal')->fontFamily('mono')->searchable()
                ->description(fn (QuestionAudit $record) => $record->course?->code)
                ->url(fn (QuestionAudit $record) => $record->question ? \App\Filament\Resources\Questions\QuestionResource::getUrl('edit', ['record' => $record->question_id]) : null) : null,
            TextColumn::make('user_name')->label('Oleh')->searchable(),
            TextColumn::make('action')->label('Aksi')->badge()
                ->formatStateUsing(fn ($state) => QuestionAudit::ACTIONS[$state] ?? $state)
                ->color(fn ($state) => ['created' => 'success', 'imported' => 'info', 'duplicated' => 'info', 'status' => 'warning', 'deleted' => 'danger'][$state] ?? 'gray'),
            TextColumn::make('summary')->label('Perubahan')->wrap()
                ->state(fn (QuestionAudit $record) => $record->summary() ?: 'Tanpa rincian')
                ->description(fn (QuestionAudit $record) => $record->note),
        ]));
    }
}

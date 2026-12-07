<?php

namespace App\Filament\Resources\Courses\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CoursesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'questions as published_count' => fn ($q) => $q->where('status', 'published'),
                'questions as pending_count' => fn ($q) => $q->whereIn('status', ['draft', 'review']),
                'students',
            ]))
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->searchable()->sortable()->fontFamily('mono'),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('published_count')->label('Soal terbit')->numeric()->sortable(),
                TextColumn::make('pending_count')->label('Draf/tinjau')->numeric(),
                TextColumn::make('students_count')->label('Akun peserta')->numeric()->sortable(),
                TextColumn::make('exam_n')->label('Format')->formatStateUsing(fn ($state, $record) => "{$state} soal · {$record->exam_minutes} mnt"),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->recordActions([EditAction::make(), ViewAction::make()]);
    }
}

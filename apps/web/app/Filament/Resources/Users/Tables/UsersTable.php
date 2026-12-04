<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class UsersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->withCount(['courses', 'attempts']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('email')->searchable(),
                TextColumn::make('role')->label('Peran')->badge()->formatStateUsing(fn ($state) => User::ROLES[$state] ?? $state)
                    ->color(fn ($state) => ['admin' => 'danger', 'penyusun' => 'info'][$state] ?? 'gray'),
                TextColumn::make('courses_count')->label('MK')->numeric(),
                TextColumn::make('attempts_count')->label('Sesi')->numeric()->sortable(),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->label('Peran')->options(User::ROLES)])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}

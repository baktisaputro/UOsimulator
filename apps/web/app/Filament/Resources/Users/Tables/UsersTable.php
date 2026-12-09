<?php

namespace App\Filament\Resources\Users\Tables;

use App\Models\User;
use App\Support\Contributor;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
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
                TextColumn::make('attempts_count')->label('Simulasi')->numeric()->sortable(),
                TextColumn::make('created_at')->label('Terdaftar')->date('d M Y')->sortable(),
            ])
            ->filters([SelectFilter::make('role')->label('Peran')->options(User::ROLES)])
            ->recordActions([
                EditAction::make(),
                Action::make('revokeContributor')->label('Cabut kontributor')->icon('heroicon-o-user-minus')->color('warning')
                    ->visible(fn (User $record) => $record->role === 'penyusun')->requiresConfirmation()
                    ->modalDescription('Akses ke panel, ekstensi, dan unduhan langsung tertutup. Soal yang sudah terbit tetap tampil dengan nama penyusunnya.')
                    ->action(function (User $record) {
                        Contributor::revoke($record, auth()->user());
                        Notification::make()->title("Peran kontributor {$record->name} dicabut")->success()->send();
                    }),
                DeleteAction::make(),
            ]);
    }
}

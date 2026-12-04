<?php

namespace App\Filament\Resources\Courses\RelationManagers;

use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ModulesRelationManager extends RelationManager
{
    protected static string $relationship = 'modules';

    protected static ?string $title = 'Modul';

    public function isReadOnly(): bool
    {
        return ! auth()->user()->isAdmin();
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('number')->label('Nomor modul')->numeric()->minValue(1)->maxValue(20)->required(),
            TextInput::make('title')->label('Judul')->required()->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')->label('No.')->formatStateUsing(fn ($state) => "M{$state}"),
                TextColumn::make('title')->label('Judul'),
            ])
            ->headerActions([CreateAction::make()])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }
}

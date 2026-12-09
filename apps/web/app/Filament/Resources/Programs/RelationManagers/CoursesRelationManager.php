<?php

namespace App\Filament\Resources\Programs\RelationManagers;

use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Pemetaan MK ↔ program studi dengan semester saran dan penanda MK umum. */
class CoursesRelationManager extends RelationManager
{
    protected static string $relationship = 'courses';

    protected static ?string $title = 'Mata kuliah';

    private static function pivotFields(): array
    {
        return [
            TextInput::make('suggested_semester')->label('Semester saran')->numeric()->integer()->minValue(1)->maxValue(14)
                ->helperText('Kosongkan bila tidak terikat semester.'),
            Toggle::make('is_general')->label('MK umum lintas prodi (mis. MKWI)')->inline(false),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components(self::pivotFields());
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('code')
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')->label('Kode')->fontFamily('mono')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable(),
                TextColumn::make('suggested_semester')->label('Semester saran')->placeholder('Belum diisi')->sortable(),
                TextColumn::make('is_general')->label('Jenis')->badge()->formatStateUsing(fn ($state) => $state ? 'MK umum' : 'Prodi')->color(fn ($state) => $state ? 'info' : 'gray'),
            ])
            ->headerActions([
                AttachAction::make()->label('Petakan MK')->preloadRecordSelect()
                    ->recordSelectSearchColumns(['code', 'name'])
                    ->schema(fn (AttachAction $action) => [$action->getRecordSelect(), ...self::pivotFields()]),
            ])
            ->recordActions([EditAction::make(), DetachAction::make()->label('Lepas')]);
    }
}

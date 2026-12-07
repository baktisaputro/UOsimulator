<?php

namespace App\Filament\Resources\PointRules;

use App\Models\PointRule;
use App\Models\Question;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/** PRD §4.6: aturan poin berversi. Nilai baru = baris baru; baris lama dinonaktifkan, tidak diubah. */
class PointRuleResource extends Resource
{
    protected static ?string $navigationLabel = 'Aturan Poin';

    protected static ?string $model = PointRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsVertical;

    protected static string|\UnitEnum|null $navigationGroup = 'Kontributor';

    protected static ?string $modelLabel = 'aturan poin';

    protected static ?string $pluralModelLabel = 'aturan poin';

    protected static ?string $slug = 'aturan-poin';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool { return auth()->user()?->isAdmin() ?? false; }
    public static function canEdit(Model $record): bool { return false; }
    public static function canDelete(Model $record): bool { return false; }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('reason')->label('Aturan')->options(PointRule::KINDS)->required()->live(),
            Select::make('question_type')->label('Jenis soal')->options(Question::TYPES)
                ->visible(fn (Get $get) => $get('reason') === 'soal_terbit')->required(fn (Get $get) => $get('reason') === 'soal_terbit'),
            TextInput::make('points')->label('Nilai')->integer()->required()->minValue(0)->maxValue(100000)
                ->helperText('Poin untuk "Poin soal terbit"; jumlah hari untuk masa tunda; jumlah poin untuk batas.'),
            DateTimePicker::make('effective_from')->label('Berlaku mulai')->default(now())->required()->seconds(false),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('effective_from', 'desc')
            ->columns([
                TextColumn::make('reason')->label('Aturan')->formatStateUsing(fn ($state) => PointRule::KINDS[$state] ?? $state),
                TextColumn::make('question_type')->label('Jenis soal')->formatStateUsing(fn ($state) => Question::TYPES[$state] ?? $state)->placeholder('—'),
                TextColumn::make('points')->label('Nilai')->numeric(),
                TextColumn::make('effective_from')->label('Berlaku mulai')->dateTime('d M Y H:i')->sortable(),
                IconColumn::make('active')->label('Aktif')->boolean(),
            ])
            ->filters([TernaryFilter::make('active')->label('Aktif')->default(true)])
            ->recordActions([
                Action::make('deactivate')->label('Nonaktifkan')->icon('heroicon-o-pause')->color('gray')
                    ->visible(fn ($record) => $record->active)->requiresConfirmation()
                    ->modalDescription('Aturan sebelumnya yang masih aktif kembali berlaku. Baris ini tetap tersimpan sebagai riwayat.')
                    ->action(function ($record) {
                        $record->update(['active' => false]);
                        Notification::make()->title('Aturan dinonaktifkan')->success()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPointRules::route('/'),
            'create' => Pages\CreatePointRule::route('/create'),
        ];
    }
}

<?php

namespace App\Filament\Resources\Questions\Tables;

use App\Filament\Resources\Questions\QuestionActions;
use App\Models\Question;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class QuestionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('ext_id')->label('ID')->searchable()->sortable()->fontFamily('mono'),
                TextColumn::make('course.code')->label('MK')->sortable(),
                TextColumn::make('mod')->label('Modul')->formatStateUsing(fn ($state, Question $r) => "M{$state} KB{$r->kb}")->sortable(),
                TextColumn::make('type')->label('Jenis')->badge()->formatStateUsing(fn ($state) => Question::TYPES[$state] ?? $state),
                TextColumn::make('preview')->label('Soal')->limit(70)->wrap()
                    ->state(fn (Question $r) => $r->body['q'] ?? $r->body['stmt'] ?? '')
                    ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q->where('body', 'like', "%{$search}%")->orWhere('topic', 'like', "%{$search}%"))),
                TextColumn::make('status')->badge()->sortable()
                    ->formatStateUsing(fn ($state) => Question::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => ['draft' => 'gray', 'review' => 'warning', 'published' => 'success'][$state] ?? 'gray'),
                TextColumn::make('author.name')->label('Penyusun')->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')->label('Diubah')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('course_id')->label('Mata kuliah')->relationship('course', 'code'),
                SelectFilter::make('status')->options(Question::STATUSES),
                SelectFilter::make('type')->label('Jenis')->options(Question::TYPES),
                SelectFilter::make('diff')->label('Kesulitan')->options([1 => 'Mudah', 2 => 'Sedang', 3 => 'Sulit']),
            ])
            ->recordActions([
                EditAction::make(),
                ActionGroup::make(QuestionActions::all()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('publishMany')->label('Terbitkan')->icon('heroicon-o-check-badge')->color('success')
                        ->visible(fn () => auth()->user()->isAdmin())->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update(['status' => Question::PUBLISHED, 'reviewer_id' => auth()->id(), 'review_note' => null])),
                    BulkAction::make('submitMany')->label('Ajukan tinjauan')->icon('heroicon-o-paper-airplane')->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->where('status', Question::DRAFT)->each->update(['status' => Question::REVIEW])),
                    DeleteBulkAction::make()->visible(fn () => auth()->user()->isAdmin()),
                ]),
            ]);
    }
}

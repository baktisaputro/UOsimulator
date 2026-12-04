<?php

namespace App\Filament\Resources\Questions;

use App\Models\Question;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/** Alur status soal: draf -> perlu ditinjau -> terbit. Hanya admin yang menerbitkan / mengembalikan. */
class QuestionActions
{
    public static function all(): array
    {
        return [self::submit(), self::publish(), self::sendBack()];
    }

    public static function submit(): Action
    {
        return Action::make('submit')->label('Ajukan tinjauan')->icon('heroicon-o-paper-airplane')->color('info')
            ->visible(fn (Question $record) => $record->status === Question::DRAFT)
            ->requiresConfirmation()
            ->action(function (Question $record) {
                $record->update(['status' => Question::REVIEW]);
                Notification::make()->title('Soal diajukan untuk ditinjau')->success()->send();
            });
    }

    public static function publish(): Action
    {
        return Action::make('publish')->label('Terbitkan')->icon('heroicon-o-check-badge')->color('success')
            ->visible(fn (Question $record) => auth()->user()->isAdmin() && $record->status !== Question::PUBLISHED)
            ->requiresConfirmation()->modalDescription('Soal akan langsung muncul di simulator untuk mahasiswa.')
            ->action(function (Question $record) {
                $record->update(['status' => Question::PUBLISHED, 'reviewer_id' => auth()->id(), 'review_note' => null]);
                Notification::make()->title('Soal diterbitkan')->success()->send();
            });
    }

    public static function sendBack(): Action
    {
        return Action::make('sendBack')->label('Kembalikan ke draf')->icon('heroicon-o-arrow-uturn-left')->color('warning')
            ->visible(fn (Question $record) => auth()->user()->isAdmin() && $record->status !== Question::DRAFT)
            ->schema([Textarea::make('note')->label('Catatan untuk penyusun')->required()->rows(3)])
            ->modalDescription(fn (Question $record) => $record->status === Question::PUBLISHED ? 'Soal terbit akan ditarik dari simulator.' : null)
            ->action(function (Question $record, array $data) {
                $record->update(['status' => Question::DRAFT, 'reviewer_id' => auth()->id(), 'review_note' => $data['note']]);
                Notification::make()->title('Soal dikembalikan ke draf')->warning()->send();
            });
    }
}

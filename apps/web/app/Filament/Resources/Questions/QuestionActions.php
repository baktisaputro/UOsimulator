<?php

namespace App\Filament\Resources\Questions;

use App\Models\Question;
use App\Models\QuestionAudit;
use App\Support\Contributor;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;

/** Alur status soal: draf -> perlu ditinjau -> terbit (-> ditarik). Hanya admin yang menerbitkan / mengembalikan / menarik. */
class QuestionActions
{
    public static function all(): array
    {
        return [self::submit(), self::publish(), self::sendBack(), self::withdraw(), self::duplicate()];
    }

    public static function submit(): Action
    {
        return Action::make('submit')->label('Ajukan tinjauan')->icon('heroicon-o-paper-airplane')->color('info')
            ->visible(fn (Question $record) => $record->status === Question::DRAFT)
            ->disabled(fn () => ! auth()->user()->isAdmin() && ! Contributor::hasAcceptedAgreement(auth()->user()))
            ->tooltip(fn () => auth()->user()->isAdmin() || Contributor::hasAcceptedAgreement(auth()->user()) ? null : 'Setujui Perjanjian Kontributor versi terbaru di halaman Kontribusi.')
            ->requiresConfirmation()
            ->action(function (Question $record) {
                $record->update(['status' => Question::REVIEW]);
                Notification::make()->title('Soal diajukan untuk ditinjau')->success()->send();
            });
    }

    public static function publish(): Action
    {
        return Action::make('publish')->label('Terbitkan')->icon('heroicon-o-check-badge')->color('success')
            ->visible(fn (Question $record) => auth()->user()->isAdmin() && in_array($record->status, [Question::DRAFT, Question::REVIEW], true))
            ->disabled(fn (Question $record) => ! $record->isValid())
            ->tooltip(fn (Question $record) => $record->isValid() ? null : 'Perbaiki dulu: '.implode('; ', $record->issues))
            ->requiresConfirmation()->modalDescription('Soal akan langsung muncul di simulator untuk mahasiswa.')
            ->action(function (Question $record) {
                if (! $record->isValid()) {
                    Notification::make()->title('Soal belum valid')->body(implode('; ', $record->issues))->danger()->send();

                    return;
                }
                $record->update(['status' => Question::PUBLISHED, 'reviewer_id' => auth()->id(), 'review_note' => null]);
                Notification::make()->title('Soal diterbitkan')->success()->send();
            });
    }

    public static function sendBack(): Action
    {
        return Action::make('sendBack')->label('Kembalikan ke draf')->icon('heroicon-o-arrow-uturn-left')->color('warning')
            ->visible(fn (Question $record) => auth()->user()->isAdmin() && $record->status !== Question::DRAFT)
            ->schema([Textarea::make('note')->label('Catatan untuk kontributor')->required()->rows(3)])
            ->modalDescription(fn (Question $record) => $record->status === Question::PUBLISHED ? 'Soal terbit akan ditarik dari simulator.' : null)
            ->action(function (Question $record, array $data) {
                $record->update(['status' => Question::DRAFT, 'reviewer_id' => auth()->id(), 'review_note' => $data['note']]);
                Notification::make()->title('Soal dikembalikan ke draf')->warning()->send();
            });
    }

    /** Tarik soal terbit karena salah/melanggar: keluar dari simulator, poin kontributornya dibatalkan (§4.6). */
    public static function withdraw(): Action
    {
        return Action::make('withdraw')->label('Tarik soal')->icon('heroicon-o-no-symbol')->color('danger')
            ->visible(fn (Question $record) => auth()->user()->isAdmin() && $record->status === Question::PUBLISHED)
            ->schema([Textarea::make('note')->label('Alasan penarikan')->required()->rows(3)])
            ->modalDescription('Soal keluar dari simulator dan tidak bisa diubah kontributor. Gunakan "Kembalikan ke draf" bila soal hanya perlu diperbaiki.')
            ->action(function (Question $record, array $data) {
                $record->update(['status' => Question::WITHDRAWN, 'reviewer_id' => auth()->id(), 'review_note' => $data['note']]);
                Notification::make()->title('Soal ditarik')->warning()->send();
            });
    }

    /** Salinan sebagai draf baru milik pengguna saat ini, dengan ID unik berikutnya. */
    public static function duplicate(): Action
    {
        return Action::make('duplicate')->label('Duplikat')->icon('heroicon-o-document-duplicate')->color('gray')
            ->requiresConfirmation()->modalDescription('Salinan dibuat sebagai draf baru dengan ID berikutnya.')
            ->action(function (Question $record, Action $action) {
                $copy = QuestionAudit::within(['action' => 'duplicated', 'note' => "Salinan dari {$record->ext_id}"], function () use ($record) {
                    $copy = $record->replicate(['status', 'reviewer_id', 'review_note', 'issues']);
                    $copy->ext_id = self::nextId($record);
                    $copy->status = Question::DRAFT;
                    $copy->author_id = auth()->id();
                    $copy->save();

                    return $copy;
                });
                Notification::make()->title("Disalin sebagai {$copy->ext_id}")->success()->send();
                $action->redirect(QuestionResource::getUrl('edit', ['record' => $copy]));
            });
    }

    public static function nextId(Question $q): string
    {
        preg_match('/^(.*?)(\d+)$/', $q->ext_id, $m);
        [$prefix, $width] = $m ? [$m[1], strlen($m[2])] : [$q->ext_id.'-', 3];
        $max = Question::where('course_id', $q->course_id)->where('ext_id', 'like', $prefix.'%')->pluck('ext_id')
            ->map(fn ($id) => preg_match('/^'.preg_quote($prefix, '/').'(\d+)$/', $id, $x) ? (int) $x[1] : 0)->max();

        return $prefix.str_pad((string) ($max + 1), $width, '0', STR_PAD_LEFT);
    }
}

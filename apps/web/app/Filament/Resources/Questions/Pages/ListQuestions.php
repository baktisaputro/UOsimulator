<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Console\Commands\ImportBanks;
use App\Filament\Resources\Questions\QuestionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Validator;

class ListQuestions extends ListRecords
{
    protected static string $resource = QuestionResource::class;

    public function getSubheading(): ?string
    {
        $u = auth()->user();

        return ! $u->isAdmin() && ! \App\Support\Contributor::hasAcceptedAgreement($u)
            ? 'Perjanjian Kontributor diperbarui. Setujui versi terbaru di halaman Kontribusi (/kontribusi) sebelum mengajukan soal baru.'
            : 'Semua soal per MK. Soal baru masuk sebagai draf, ditinjau, lalu terbit di simulator.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')->label('Impor JSON')->icon('heroicon-o-arrow-up-tray')->color('gray')
                ->modalDescription('File bank soal format simulator (data/*.json). Soal baru masuk sebagai draf. ID soal yang sudah ada dilewati, kecuali Anda admin (diperbarui).')
                ->schema([FileUpload::make('file')->label('File JSON')->acceptedFileTypes(['application/json', 'text/plain'])->storeFiles(false)->required()])
                ->action(function (array $data) {
                    $bank = json_decode($data['file']->get(), true);
                    $v = Validator::make(is_array($bank) ? $bank : [], [
                        'code' => 'required|string|max:20', 'name' => 'required|string',
                        'questions' => 'required|array|min:1',
                        'questions.*.id' => 'required|string|max:30',
                        'questions.*.type' => 'required|in:single,multiple,combo,cause,analysis,essay',
                        'questions.*.mod' => 'required|integer',
                    ]);
                    if ($v->fails()) {
                        Notification::make()->title('File tidak valid')->body($v->errors()->first())->danger()->send();

                        return;
                    }
                    $user = auth()->user();
                    $course = \App\Models\Course::where('code', $bank['code'])->first();
                    if (! $user->isAdmin() && ! \App\Support\Contributor::hasAcceptedAgreement($user)) {
                        Notification::make()->title('Setujui Perjanjian Kontributor dulu')->body('Perjanjian diperbarui. Setujui versi terbaru di halaman Kontribusi.')->danger()->send();

                        return;
                    }
                    if (! $user->isAdmin() && ! $user->canContributeTo($course?->id)) {
                        Notification::make()->title('Mata kuliah tidak diizinkan')->body("Anda belum disetujui untuk menyusun soal {$bank['code']}.")->danger()->send();

                        return;
                    }
                    [$new, $upd, $skip] = ImportBanks::importBank($bank, 'draft', authorId: $user->id, updateExisting: $user->isAdmin());
                    Notification::make()->title("{$bank['code']}: $new soal baru (draf)")
                        ->body(($upd ? "$upd diperbarui. " : '').($skip ? "$skip dilewati karena ID sudah ada." : ''))->success()->send();
                }),
            CreateAction::make()->label('Soal baru'),
        ];
    }
}

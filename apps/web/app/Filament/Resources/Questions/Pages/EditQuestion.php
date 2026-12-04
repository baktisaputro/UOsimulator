<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionActions;
use App\Filament\Resources\Questions\QuestionResource;
use App\Support\QuestionFormData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\HtmlString;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [...QuestionActions::all(), DeleteAction::make()];
    }

    public function getSubheading(): ?HtmlString
    {
        $issues = $this->getRecord()->issues;

        return $issues ? new HtmlString('<span style="color:#b3261e">Belum valid, tidak bisa diterbitkan: '.e(implode('; ', $issues)).'</span>') : null;
    }

    /** Setelah simpan, muat ulang status validasi agar subjudul & tombol Terbitkan ikut berubah. */
    protected function afterSave(): void
    {
        $this->getRecord()->refresh();
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        return QuestionFormData::toForm($data);
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return QuestionFormData::fromForm($data, $this->getRecord());
    }
}

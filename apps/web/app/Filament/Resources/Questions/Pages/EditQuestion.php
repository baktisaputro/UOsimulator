<?php

namespace App\Filament\Resources\Questions\Pages;

use App\Filament\Resources\Questions\QuestionActions;
use App\Filament\Resources\Questions\QuestionResource;
use App\Support\QuestionFormData;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditQuestion extends EditRecord
{
    protected static string $resource = QuestionResource::class;

    protected function getHeaderActions(): array
    {
        return [...QuestionActions::all(), DeleteAction::make()];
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

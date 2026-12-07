<?php

namespace App\Filament\Resources\PointRules\Pages;

use App\Filament\Resources\PointRules\PointRuleResource;
use App\Models\QuestionAudit;
use Filament\Resources\Pages\CreateRecord;

class CreatePointRule extends CreateRecord
{
    protected static string $resource = PointRuleResource::class;

    protected static ?string $title = 'Ubah nilai aturan poin';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $data + ['active' => true, 'created_by' => auth()->id(), 'question_type' => null];
    }

    protected function afterCreate(): void
    {
        $r = $this->record;
        QuestionAudit::create([
            'user_id' => auth()->id(), 'user_name' => auth()->user()->name, 'action' => 'poin',
            'changes' => ['aturan' => [null, "{$r->reason}".($r->question_type ? "/{$r->question_type}" : '')." = {$r->points}"]],
            'note' => 'Aturan poin baru berlaku '.$r->effective_from->format('d M Y H:i'),
        ]);
    }
}

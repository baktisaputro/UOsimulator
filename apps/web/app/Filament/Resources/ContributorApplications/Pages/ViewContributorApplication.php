<?php

namespace App\Filament\Resources\ContributorApplications\Pages;

use App\Filament\Resources\ContributorApplications\ContributorApplicationResource;
use Filament\Resources\Pages\ViewRecord;

class ViewContributorApplication extends ViewRecord
{
    protected static string $resource = ContributorApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return ContributorApplicationResource::decisionActions();
    }
}

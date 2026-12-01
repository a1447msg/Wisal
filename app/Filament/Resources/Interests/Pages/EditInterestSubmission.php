<?php

namespace App\Filament\Resources\Interests\Pages;

use App\Filament\Resources\Interests\InterestSubmissionResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditInterestSubmission extends EditRecord
{
    protected static string $resource = InterestSubmissionResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function afterSave(): void
    {
        \App\Services\Audit::log('interestsubmission.updated', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}

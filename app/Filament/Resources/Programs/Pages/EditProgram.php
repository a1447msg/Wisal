<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditProgram extends EditRecord
{
    protected static string $resource = ProgramResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'programs', $this->record);
    }

    protected function afterSave(): void
    {
        \App\Services\Audit::log('program.updated', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}

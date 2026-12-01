<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditDocument extends EditRecord
{
    protected static string $resource = DocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'documents', $this->record);
    }

    protected function afterSave(): void
    {
        \App\Services\Audit::log('document.updated', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}

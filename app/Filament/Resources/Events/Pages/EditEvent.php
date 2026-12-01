<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditEvent extends EditRecord
{
    protected static string $resource = EventResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'events', $this->record);
    }

    protected function afterSave(): void
    {
        \App\Services\Audit::log('event.updated', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}

<?php

namespace App\Filament\Resources\Events\Pages;

use App\Filament\Resources\Events\EventResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEvent extends CreateRecord
{
    protected static string $resource = EventResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'events');
    }

    protected function afterCreate(): void
    {
        \App\Services\Audit::log('event.created', $this->record);
    }
}

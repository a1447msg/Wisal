<?php

namespace App\Filament\Resources\Documents\Pages;

use App\Filament\Resources\Documents\DocumentResource;
use Filament\Resources\Pages\CreateRecord;

class CreateDocument extends CreateRecord
{
    protected static string $resource = DocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'documents');
    }

    protected function afterCreate(): void
    {
        \App\Services\Audit::log('document.created', $this->record);
    }
}

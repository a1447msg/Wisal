<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Forms\FormVersioning;
use Filament\Resources\Pages\CreateRecord;

class CreateForm extends CreateRecord
{
    protected static string $resource = FormResource::class;

    protected array $fieldsState = [];

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->fieldsState = $data['fields_state'] ?? [];
        unset($data['fields_state']);

        return $data;
    }

    protected function afterCreate(): void
    {
        FormVersioning::save($this->record, $this->fieldsState);
    }
}

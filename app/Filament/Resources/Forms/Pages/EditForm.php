<?php

namespace App\Filament\Resources\Forms\Pages;

use App\Filament\Resources\Forms\FormResource;
use App\Filament\Resources\Forms\FormVersioning;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditForm extends EditRecord
{
    protected static string $resource = FormResource::class;

    protected array $fieldsState = [];

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()->hidden(fn () => $this->record->versions()->whereNotNull('locked_at')->exists())];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['fields_state'] = FormVersioning::fieldsState($this->record);

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->fieldsState = $data['fields_state'] ?? [];
        unset($data['fields_state']);

        return $data;
    }

    protected function afterSave(): void
    {
        FormVersioning::save($this->record, $this->fieldsState);
        $this->record->unsetRelation('currentVersion');
        $this->fillForm();
    }
}

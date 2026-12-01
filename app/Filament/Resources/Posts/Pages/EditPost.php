<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'posts', $this->record);
    }

    protected function afterSave(): void
    {
        \App\Services\Audit::log('post.updated', $this->record, ['fields' => array_keys($this->record->getChanges())]);
    }
}

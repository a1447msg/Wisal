<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Resources\Pages\PageResource;
use App\Filament\Support\Publishing;
use App\Services\Audit;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return Publishing::enforce($data, 'pages');
    }

    protected function afterCreate(): void
    {
        $this->record->revisions()->create(['user_id' => auth()->id(), 'snapshot' => $this->record->toSnapshot(), 'note' => 'created']);
        Audit::log('page.created', $this->record);
    }
}

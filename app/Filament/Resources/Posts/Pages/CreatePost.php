<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePost extends CreateRecord
{
    protected static string $resource = PostResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'posts');
    }

    protected function afterCreate(): void
    {
        \App\Services\Audit::log('post.created', $this->record);
    }
}

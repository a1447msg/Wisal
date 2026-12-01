<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Resources\Media\MediaResource;
use App\Services\MediaLibrary;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateMedia extends CreateRecord
{
    protected static string $resource = MediaResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $disk = $data['disk'] === 'local' && auth()->user()->can('media.view_private') ? 'local' : 'public';
        $path = $data[$disk . '_file'] ?? $data['public_file'];
        try {
            return MediaLibrary::register($disk, $path, $data['original_name'] ?? null, [
                'title' => $data['title'] ?? null,
                'alt' => $data['alt'] ?? null,
                'description' => $data['description'] ?? null,
            ]);
        } catch (\InvalidArgumentException $e) {
            Notification::make()->title($e->getMessage())->danger()->send();
            $this->halt();
        }
    }
}

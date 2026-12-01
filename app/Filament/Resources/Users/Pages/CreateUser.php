<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    use SyncsAssignments;

    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return $this->extractAssignments($data, null) + ['password' => null];
    }

    protected function afterCreate(): void
    {
        $this->applyAssignments($this->record);
        UserResource::sendInvitation($this->record);
    }
}

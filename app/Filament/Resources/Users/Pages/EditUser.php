<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditUser extends EditRecord
{
    use SyncsAssignments;

    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [UserResource::inviteAction()->record($this->record), DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $data['role_ids'] = $this->record->roles()->pluck('id')->all();
        $data['program_ids'] = $this->record->programs()->pluck('programs.id')->all();
        $data['event_ids'] = $this->record->events()->pluck('events.id')->all();

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return $this->extractAssignments($data, $this->record);
    }

    protected function afterSave(): void
    {
        $this->applyAssignments($this->record);
    }
}

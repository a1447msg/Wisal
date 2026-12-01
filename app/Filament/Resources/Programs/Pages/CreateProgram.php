<?php

namespace App\Filament\Resources\Programs\Pages;

use App\Filament\Resources\Programs\ProgramResource;
use Filament\Resources\Pages\CreateRecord;

class CreateProgram extends CreateRecord
{
    protected static string $resource = ProgramResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        return \App\Filament\Support\Publishing::enforce($data, 'programs');
    }

    protected function afterCreate(): void
    {
        \App\Services\Audit::log('program.created', $this->record);
    }
}

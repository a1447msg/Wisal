<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\AccountGuard;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Role;

class CreateRole extends CreateRecord
{
    use ManagesPermissions;

    protected static string $resource = RoleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data = $this->extractPermissions($data);
        // validate BEFORE creating anything
        AccountGuard::assertCanSetRolePermissions(auth()->user(), new Role(['name' => $data['name']]), $this->permissionNames);

        return $data + ['guard_name' => 'web'];
    }

    protected function afterCreate(): void
    {
        $this->applyPermissions($this->record);
    }
}

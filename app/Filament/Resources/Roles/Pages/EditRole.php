<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Filament\Resources\Roles\RoleResource;
use App\Services\AccountGuard;
use App\Services\Permissions;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRole extends EditRecord
{
    use ManagesPermissions;

    protected static string $resource = RoleResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $names = $this->record->permissions()->pluck('name')->all();
        foreach (array_keys(Permissions::MODULES) as $module) {
            $data['perm'][$module] = array_values(array_filter($names, fn ($n) => str_starts_with($n, $module . '.')));
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = $this->extractPermissions($data);
        AccountGuard::assertCanSetRolePermissions(auth()->user(), $this->record, $this->permissionNames);
        unset($data['name']);

        return $data;
    }

    protected function afterSave(): void
    {
        $this->applyPermissions($this->record);
    }
}

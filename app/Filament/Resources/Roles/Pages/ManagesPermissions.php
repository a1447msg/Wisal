<?php

namespace App\Filament\Resources\Roles\Pages;

use App\Services\AccountGuard;
use App\Services\Audit;
use Spatie\Permission\Models\Role;

trait ManagesPermissions
{
    protected array $permissionNames = [];

    protected function extractPermissions(array $data): array
    {
        $this->permissionNames = collect($data['perm'] ?? [])->flatten()->filter()->values()->all();
        unset($data['perm']);

        return $data;
    }

    protected function applyPermissions(Role $role): void
    {
        AccountGuard::assertCanSetRolePermissions(auth()->user(), $role, $this->permissionNames);
        $before = $role->permissions()->pluck('name')->sort()->values()->all();
        $role->syncPermissions($this->permissionNames);
        $after = collect($this->permissionNames)->sort()->values()->all();
        if ($before !== $after) {
            Audit::log('role.permissions_changed', $role, ['added' => array_values(array_diff($after, $before)), 'removed' => array_values(array_diff($before, $after))]);
        }
    }
}

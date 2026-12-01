<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Role;

/**
 * Server-side safety rules for accounts, roles and permissions.
 * They apply to every actor, including super admins.
 */
class AccountGuard
{
    /**
     * @param  array<int,int|string>  $roleIds
     */
    public static function assertCanAssignRoles(User $actor, ?User $target, array $roleIds): void
    {
        $roles = Role::query()->whereIn('id', $roleIds)->with('permissions')->get();

        if ($target && $actor->is($target)) {
            $current = $target->roles()->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
            $requested = collect($roleIds)->map(fn ($id) => (int) $id)->sort()->values()->all();
            if ($current !== $requested) {
                throw ValidationException::withMessages(['data.roles' => __('admin.guard.no_self_role_change')]);
            }

            return;
        }

        if ($roles->contains('name', User::SUPER_ADMIN) && ! $actor->isSuperAdmin()) {
            throw ValidationException::withMessages(['data.roles' => __('admin.guard.only_super_admin_grants_super_admin')]);
        }

        if (! $actor->isSuperAdmin()) {
            $actorPermissions = $actor->getAllPermissions()->pluck('name')->all();
            foreach ($roles as $role) {
                $extra = array_diff($role->permissions->pluck('name')->all(), $actorPermissions);
                if ($extra !== []) {
                    throw ValidationException::withMessages(['data.roles' => __('admin.guard.role_exceeds_your_permissions', ['role' => $role->name])]);
                }
            }
        }

        if ($target && $target->isSuperAdmin() && ! $roles->contains('name', User::SUPER_ADMIN)) {
            self::assertNotLastSuperAdmin($target);
        }
    }

    /**
     * @param  array<int,string>  $permissionNames
     */
    public static function assertCanSetRolePermissions(User $actor, Role $role, array $permissionNames): void
    {
        if ($role->name === User::SUPER_ADMIN) {
            throw ValidationException::withMessages(['data.permissions' => __('admin.guard.super_admin_role_locked')]);
        }
        if ($actor->isSuperAdmin()) {
            return;
        }
        if ($actor->hasRole($role->name)) {
            throw ValidationException::withMessages(['data.permissions' => __('admin.guard.no_edit_own_role')]);
        }
        $extra = array_diff($permissionNames, $actor->getAllPermissions()->pluck('name')->all());
        if ($extra !== []) {
            throw ValidationException::withMessages(['data.permissions' => __('admin.guard.permissions_exceed_yours')]);
        }
    }

    public static function assertNotLastSuperAdmin(User $target): void
    {
        if (! $target->isSuperAdmin()) {
            return;
        }
        $others = User::role(User::SUPER_ADMIN)->where('is_active', true)->whereKeyNot($target->id)->count();
        if ($others === 0) {
            throw ValidationException::withMessages(['data.is_active' => __('admin.guard.last_super_admin')]);
        }
    }
}

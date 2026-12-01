<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach (Permissions::all() as $name) {
            Permission::findOrCreate($name, 'web');
        }
        // Super admin holds every permission explicitly (no Gate::before bypass),
        // so hard safety rules in policies still apply to everyone.
        Role::findOrCreate(User::SUPER_ADMIN, 'web')->syncPermissions(Permissions::all());

        foreach (Permissions::roles() as $role => $permissions) {
            $r = Role::findOrCreate($role, 'web');
            // Only seed permissions on first creation: admins may have customised roles since.
            if ($r->wasRecentlyCreated || $r->permissions()->count() === 0) {
                $r->syncPermissions($permissions);
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}

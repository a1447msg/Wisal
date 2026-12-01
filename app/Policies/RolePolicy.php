<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class RolePolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'roles';
    }

    public function update(User $user, Model $record): bool
    {
        if ($record->name === User::SUPER_ADMIN) {
            return false; // super admin role is implicit (all permissions) and not editable
        }

        return $this->can($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        if ($record->name === User::SUPER_ADMIN || $record->users()->exists()) {
            return false;
        }

        return $this->can($user, 'delete');
    }
}

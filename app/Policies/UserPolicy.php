<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Account management. Note: Gate::before grants super admins everything EXCEPT
 * the explicit safety rules enforced in App\Services\AccountGuard (last super
 * admin, self-escalation), which run regardless of role.
 */
class UserPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'users';
    }

    public function update(User $user, Model $record): bool
    {
        // Non-super-admins can never edit a super admin account.
        if ($record->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return $this->can($user, 'update');
    }

    public function delete(User $user, Model $record): bool
    {
        if ($user->is($record)) {
            return false;
        }
        if ($record->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return $this->can($user, 'delete');
    }
}

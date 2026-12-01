<?php

namespace App\Observers;

use App\Models\User;
use App\Services\AccountGuard;
use App\Services\Audit;

class UserObserver
{
    public function updating(User $user): void
    {
        if ($user->isDirty('is_active') && ! $user->is_active) {
            AccountGuard::assertNotLastSuperAdmin($user);
        }
    }

    public function updated(User $user): void
    {
        $changes = array_keys($user->getChanges());
        $changes = array_values(array_diff($changes, ['updated_at', 'remember_token', 'last_login_at']));
        if ($changes !== []) {
            // Only field NAMES for sensitive fields; values are redacted by Audit.
            Audit::log('user.updated', $user, ['fields' => $changes, 'is_active' => $user->is_active]);
        }
    }

    public function created(User $user): void
    {
        Audit::log('user.created', $user, ['email' => $user->email]);
    }

    public function deleting(User $user): void
    {
        AccountGuard::assertNotLastSuperAdmin($user);
    }

    public function deleted(User $user): void
    {
        Audit::log('user.deleted', $user, ['email' => $user->email]);
    }
}

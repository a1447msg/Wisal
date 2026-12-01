<?php

namespace App\Filament\Resources\Users\Pages;

use App\Models\User;
use App\Services\AccountGuard;
use App\Services\Audit;
use Spatie\Permission\Models\Role;

/** Role & assignment sync with server-side escalation checks. */
trait SyncsAssignments
{
    protected array $pendingRoles = [];

    protected array $pendingPrograms = [];

    protected array $pendingEvents = [];

    protected bool $rolesTouched = false;

    protected function extractAssignments(array $data, ?User $target): array
    {
        $this->rolesTouched = array_key_exists('role_ids', $data) && ! ($target && $target->is(auth()->user()));
        $this->pendingRoles = array_map('intval', $data['role_ids'] ?? []);
        $this->pendingPrograms = array_map('intval', $data['program_ids'] ?? []);
        $this->pendingEvents = array_map('intval', $data['event_ids'] ?? []);
        if ($this->rolesTouched) {
            AccountGuard::assertCanAssignRoles(auth()->user(), $target, $this->pendingRoles);
        }
        if ($target && $target->is(auth()->user())) {
            unset($data['is_active']); // cannot deactivate yourself
        }
        unset($data['role_ids'], $data['program_ids'], $data['event_ids'], $data['password'], $data['app_authentication_secret'], $data['app_authentication_recovery_codes']);

        return $data;
    }

    protected function applyAssignments(User $user): void
    {
        if ($this->rolesTouched) {
            $before = $user->roles()->pluck('name')->all();
            $user->syncRoles(Role::query()->whereIn('id', $this->pendingRoles)->get());
            $after = $user->fresh()->roles()->pluck('name')->all();
            if ($before !== $after) {
                Audit::log('user.roles_changed', $user, ['from' => $before, 'to' => $after]);
            }
        }
        $user->programs()->sync($this->pendingPrograms);
        $user->events()->sync($this->pendingEvents);
    }
}

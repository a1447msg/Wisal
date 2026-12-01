<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Programs & events. Users without "registrations.view_all" who are assigned
 * to specific offerings can only edit those offerings.
 */
abstract class OfferingPolicy extends ModulePolicy
{
    public function update(User $user, Model $record): bool
    {
        return parent::update($user, $record) && $this->withinScope($user, $record);
    }

    public function delete(User $user, Model $record): bool
    {
        // Never allow deleting an offering that has registrations (they would be orphaned).
        if ($record->registrations()->exists()) {
            return false;
        }

        return $this->can($user, 'delete') && $this->withinScope($user, $record);
    }

    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    protected function withinScope(User $user, Model $record): bool
    {
        if ($user->hasPermissionTo('registrations.view_all') || $user->hasPermissionTo('programs.publish') || $user->hasPermissionTo('events.publish')) {
            return true;
        }
        $hasAnyAssignment = $user->programs()->exists() || $user->events()->exists();

        return ! $hasAnyAssignment || $record->assignedUsers()->whereKey($user->id)->exists()
            || (method_exists($record, 'program') && $record->program && $record->program->assignedUsers()->whereKey($user->id)->exists());
    }
}

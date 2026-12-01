<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Base policy mapping standard abilities to "{module}.{action}" permissions.
 * Super admins are granted everything through Gate::before (AppServiceProvider).
 */
abstract class ModulePolicy
{
    abstract protected function module(): string;

    protected function can(User $user, string $action): bool
    {
        return $user->is_active && $user->hasPermissionTo($this->module() . '.' . $action);
    }

    public function viewAny(User $user): bool
    {
        return $this->can($user, 'view');
    }

    public function view(User $user, Model $record): bool
    {
        return $this->can($user, 'view');
    }

    public function create(User $user): bool
    {
        return $this->can($user, 'create');
    }

    public function update(User $user, Model $record): bool
    {
        if (! $this->can($user, 'update')) {
            return false;
        }
        // Editing live (published/scheduled/archived) content is equivalent to publishing.
        if ($this->isNonDraftPublishable($record) && ! $this->can($user, 'publish')) {
            return false;
        }

        return true;
    }

    protected function isNonDraftPublishable(Model $record): bool
    {
        return in_array(\App\Models\Concerns\Publishable::class, class_uses_recursive($record), true)
            && $record->status !== \App\Enums\ContentStatus::Draft;
    }

    public function delete(User $user, Model $record): bool
    {
        return $this->can($user, 'delete');
    }

    public function deleteAny(User $user): bool
    {
        return $this->can($user, 'delete');
    }

    public function restore(User $user, Model $record): bool
    {
        return $this->can($user, 'delete');
    }

    public function restoreAny(User $user): bool
    {
        return $this->can($user, 'delete');
    }

    /** Permanent deletion is reserved to super admins (Gate::before). */
    public function forceDelete(User $user, Model $record): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return $this->can($user, 'update');
    }

    public function publish(User $user, ?Model $record = null): bool
    {
        return $this->can($user, 'publish');
    }
}

<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\Program;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RegistrationPolicy extends ModulePolicy
{
    protected function module(): string
    {
        return 'registrations';
    }

    /** Record-level scope: assigned staff only see registrations of their offerings. */
    public static function scopeQuery(Builder $query, User $user): Builder
    {
        if ($user->isSuperAdmin() || $user->hasPermissionTo('registrations.view_all')) {
            return $query;
        }
        $programIds = $user->programs()->pluck('programs.id');
        $eventIds = Event::query()->withoutGlobalScopes()
            ->where(fn ($q) => $q->whereIn('id', $user->events()->pluck('events.id'))->orWhereIn('program_id', $programIds))
            ->pluck('id');

        return $query->where(function (Builder $q) use ($programIds, $eventIds) {
            $q->where(fn ($w) => $w->where('registrable_type', (new Program)->getMorphClass())->whereIn('registrable_id', $programIds))
                ->orWhere(fn ($w) => $w->where('registrable_type', (new Event)->getMorphClass())->whereIn('registrable_id', $eventIds));
        });
    }

    public function view(User $user, Model $record): bool
    {
        return $this->can($user, 'view') && static::scopeQuery(Registration::query()->whereKey($record->getKey()), $user)->exists();
    }

    public function update(User $user, Model $record): bool
    {
        return $this->can($user, 'update') && $this->view($user, $record);
    }

    public function decide(User $user, Model $record): bool
    {
        return $this->can($user, 'decide') && $this->view($user, $record);
    }

    public function export(User $user): bool
    {
        return $this->can($user, 'export');
    }

    public function create(User $user): bool
    {
        return false; // registrations come from the public forms
    }

    public function delete(User $user, Model $record): bool
    {
        return false; // use the "cancelled" status; history is preserved
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}

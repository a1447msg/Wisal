<?php

namespace App\Models\Concerns;

use App\Enums\RegistrationMode;
use App\Enums\RegistrationStatus;
use App\Models\Audience;
use App\Models\Category;
use App\Models\Form;
use App\Models\Media;
use App\Models\Neighborhood;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Shared behaviour of Program and Event: taxonomy relations, assigned staff,
 * registrations and the public registration state.
 */
trait IsOffering
{
    public function initializeIsOffering(): void
    {
        $this->casts['registration_mode'] = RegistrationMode::class;
        $this->casts['registration_opens_at'] = 'datetime';
        $this->casts['registration_closes_at'] = 'datetime';
        $this->casts['requires_guardian'] = 'boolean';
        $this->casts['waitlist_enabled'] = 'boolean';
        $this->casts['is_featured'] = 'boolean';
        $this->casts['capacity'] = 'integer';
    }

    abstract protected function pivotPrefix(): string;

    public function audiences(): BelongsToMany
    {
        return $this->belongsToMany(Audience::class, $this->pivotPrefix() . '_audience');
    }

    public function neighborhoods(): BelongsToMany
    {
        return $this->belongsToMany(Neighborhood::class, $this->pivotPrefix() . '_neighborhood');
    }

    public function assignedUsers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, $this->pivotPrefix() . '_user');
    }

    public function registrations(): MorphMany
    {
        return $this->morphMany(Registration::class, 'registrable');
    }

    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function scopeAssignedTo(Builder $query, User $user): Builder
    {
        return $query->whereHas('assignedUsers', fn (Builder $q) => $q->whereKey($user->getKey()));
    }

    public function acceptedCount(): int
    {
        return $this->registrations()->where('status', RegistrationStatus::Accepted->value)->count();
    }

    public function remainingSeats(): ?int
    {
        if ($this->capacity === null) {
            return null;
        }

        return max(0, $this->capacity - $this->acceptedCount());
    }

    /**
     * Public registration state: disabled | upcoming | open | waitlist | full | closed.
     */
    public function registrationState(): string
    {
        if ($this->registration_mode === RegistrationMode::Disabled || $this->registration_mode === null) {
            return 'disabled';
        }
        if ($this->registration_mode === RegistrationMode::Closed) {
            return 'closed';
        }
        if ($this->registration_opens_at && $this->registration_opens_at->isFuture()) {
            return 'upcoming';
        }
        if ($this->registration_closes_at && $this->registration_closes_at->isPast()) {
            return 'closed';
        }
        if ($this->hasEnded()) {
            return 'closed';
        }
        $remaining = $this->remainingSeats();
        if ($remaining === 0) {
            return $this->waitlist_enabled ? 'waitlist' : 'full';
        }

        return 'open';
    }

    public function acceptsSubmissions(): bool
    {
        return in_array($this->registrationState(), ['open', 'waitlist'], true);
    }

    public function morphKey(): string
    {
        return $this->getMorphClass();
    }
}

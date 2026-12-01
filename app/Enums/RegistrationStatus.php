<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * "New" means the request was RECEIVED. Only "Accepted" means the seat is confirmed.
 */
enum RegistrationStatus: string implements HasLabel, HasColor
{
    case New = 'new';
    case UnderReview = 'under_review';
    case Accepted = 'accepted';
    case Waitlisted = 'waitlisted';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function getLabel(): string
    {
        return __('enums.registration_status.' . $this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::New => 'info',
            self::UnderReview => 'warning',
            self::Accepted => 'success',
            self::Waitlisted => 'gray',
            self::Rejected, self::Cancelled => 'danger',
        };
    }

    /** Statuses that keep a beneficiary "actively" registered (used for duplicate prevention). */
    public function isActive(): bool
    {
        return ! in_array($this, [self::Rejected, self::Cancelled], true);
    }

    /** @return array<string, list<self>> allowed transitions */
    public static function transitions(): array
    {
        return [
            self::New->value => [self::UnderReview, self::Accepted, self::Waitlisted, self::Rejected, self::Cancelled],
            self::UnderReview->value => [self::Accepted, self::Waitlisted, self::Rejected, self::Cancelled],
            self::Waitlisted->value => [self::UnderReview, self::Accepted, self::Rejected, self::Cancelled],
            self::Accepted->value => [self::Cancelled, self::Waitlisted],
            self::Rejected->value => [self::UnderReview],
            self::Cancelled->value => [self::UnderReview],
        ];
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, self::transitions()[$this->value] ?? [], true);
    }
}

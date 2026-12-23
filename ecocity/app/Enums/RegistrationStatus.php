<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case Confirmed = 'confirmed';
    case Waitlisted = 'waitlisted';
    case CancelledByTeam = 'cancelled_by_team';
    case Excluded = 'excluded';
    case EventCancelled = 'event_cancelled';
    case Expired = 'expired';

    public function label(): string
    {
        return __('enums.registration_status.'.$this->value);
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Confirmed, self::Waitlisted];
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Confirmed => [self::CancelledByTeam, self::Excluded, self::EventCancelled],
            self::Waitlisted => [self::Confirmed, self::CancelledByTeam, self::Excluded, self::EventCancelled, self::Expired],
            default => [],
        };
    }

    public function isActive(): bool
    {
        return in_array($this, self::active(), true);
    }
}

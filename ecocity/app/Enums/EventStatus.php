<?php

namespace App\Enums;

enum EventStatus: string
{
    case Draft = 'draft';
    case Open = 'open';
    case Closed = 'closed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return __('enums.event_status.'.$this->value);
    }

    /**
     * Переходы, допустимые по схеме жизненного цикла. Дополнительные условия
     * (даты, наличие регистраций) проверяет EventStatusService.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Open, self::Cancelled],
            self::Open => [self::Draft, self::Closed, self::Cancelled],
            self::Closed => [self::Open, self::Completed, self::Cancelled],
            self::Completed, self::Cancelled => [],
        };
    }

    public function canTransitionTo(self $status): bool
    {
        return in_array($status, $this->allowedTransitions(), true);
    }

    /** @return list<self> */
    public static function published(): array
    {
        return [self::Open, self::Closed, self::Completed, self::Cancelled];
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }
}

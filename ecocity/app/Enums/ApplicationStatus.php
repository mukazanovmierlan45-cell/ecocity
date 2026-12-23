<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return __('enums.application_status.'.$this->value);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending ? [self::Approved, self::Rejected] : [];
    }
}

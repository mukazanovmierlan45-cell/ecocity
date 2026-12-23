<?php

namespace App\Enums;

enum JoinRequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';
    case Annulled = 'annulled';

    public function label(): string
    {
        return __('enums.join_request_status.'.$this->value);
    }

    /** @return list<self> */
    public function allowedTransitions(): array
    {
        return $this === self::Pending
            ? [self::Approved, self::Rejected, self::Withdrawn, self::Annulled]
            : [];
    }
}

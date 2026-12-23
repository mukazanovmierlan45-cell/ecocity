<?php

namespace App\Enums;

enum MembershipEndReason: string
{
    case Left = 'left';
    case RemovedByCaptain = 'removed_by_captain';
    case RemovedByAdmin = 'removed_by_admin';
    case Blocked = 'blocked';
    case TeamDisbanded = 'team_disbanded';

    public function label(): string
    {
        return __('enums.membership_end_reason.'.$this->value);
    }
}

<?php

namespace App\Enums;

enum AuditAction: string
{
    case Login = 'login';
    case LoginFailed = 'login_failed';
    case UserRegistered = 'user_registered';
    case ProfileUpdated = 'profile_updated';
    case PasswordChanged = 'password_changed';
    case UserBlocked = 'user_blocked';
    case UserUnblocked = 'user_unblocked';
    case ApplicationApproved = 'application_approved';
    case ApplicationRejected = 'application_rejected';
    case TeamCreated = 'team_created';
    case TeamUpdated = 'team_updated';
    case TeamDisbanded = 'team_disbanded';
    case MemberJoined = 'member_joined';
    case MemberLeft = 'member_left';
    case MemberRemoved = 'member_removed';
    case CaptainTransferred = 'captain_transferred';
    case JoinRequestRejected = 'join_request_rejected';
    case InviteCreated = 'invite_created';
    case InviteRevoked = 'invite_revoked';
    case EventCreated = 'event_created';
    case EventUpdated = 'event_updated';
    case EventDeleted = 'event_deleted';
    case EventStatusChanged = 'event_status_changed';
    case RegistrationConfirmed = 'registration_confirmed';
    case RegistrationWaitlisted = 'registration_waitlisted';
    case RegistrationCancelled = 'registration_cancelled';
    case RegistrationExcluded = 'registration_excluded';
    case RegistrationExpired = 'registration_expired';
    case AttendanceSaved = 'attendance_saved';
    case Export = 'export';

    public function label(): string
    {
        return __('audit.actions.'.$this->value);
    }
}

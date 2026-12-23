<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    // role, is_blocked и must_change_password меняются только в сервисах.
    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $attributes = [
        'role' => UserRole::User->value,
        'is_blocked' => false,
        'must_change_password' => false,
    ];

    protected function casts(): array
    {
        return [
            'role' => UserRole::class,
            'is_blocked' => 'boolean',
            'blocked_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at');
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function volunteerApplication(): HasOne
    {
        return $this->hasOne(VolunteerApplication::class);
    }

    public function participations(): HasMany
    {
        return $this->hasMany(RegistrationParticipant::class);
    }

    public function scopeAdmins(Builder $query): void
    {
        $query->where('role', UserRole::Admin);
    }

    public function scopeVolunteers(Builder $query): void
    {
        $query->where('role', UserRole::User);
    }

    public function team(): ?Team
    {
        return $this->activeMembership?->team;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function isMemberOf(Team $team): bool
    {
        return $this->activeMembership?->team_id === $team->id;
    }

    public function isCaptainOf(Team $team): bool
    {
        return $this->isMemberOf($team) && $this->activeMembership->is_captain;
    }

    public function isCaptain(): bool
    {
        return (bool) $this->activeMembership?->is_captain;
    }
}

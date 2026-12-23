<?php

namespace App\Models;

use App\Support\Text;
use Database\Factories\TeamFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Team extends Model
{
    /** @use HasFactory<TeamFactory> */
    use HasFactory;

    protected $fillable = ['name', 'description'];

    protected function casts(): array
    {
        return ['disbanded_at' => 'datetime'];
    }

    protected function name(): Attribute
    {
        return Attribute::set(fn (string $value) => Text::squish($value));
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(TeamMembership::class);
    }

    public function activeMemberships(): HasMany
    {
        return $this->memberships()->whereNull('left_at');
    }

    public function captainMembership(): HasOne
    {
        return $this->hasOne(TeamMembership::class)->whereNull('left_at')->where('is_captain', true);
    }

    public function joinRequests(): HasMany
    {
        return $this->hasMany(TeamJoinRequest::class);
    }

    public function invites(): HasMany
    {
        return $this->hasMany(TeamInvite::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereNull('disbanded_at');
    }

    /** Ищет действующую команду по названию без учёта регистра и лишних пробелов. */
    public function scopeActiveNamed(Builder $query, string $name): void
    {
        $query->whereRaw('active_name = LOWER(?)', [Text::squish($name)]);
    }

    public function captain(): ?User
    {
        return $this->captainMembership?->user;
    }

    public function isDisbanded(): bool
    {
        return $this->disbanded_at !== null;
    }
}

<?php

namespace App\Models;

use App\Enums\JoinRequestStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamJoinRequest extends Model
{
    protected $fillable = ['team_id', 'user_id', 'comment', 'decided_by', 'decided_at'];

    protected $attributes = ['status' => JoinRequestStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'status' => JoinRequestStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', JoinRequestStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === JoinRequestStatus::Pending;
    }
}

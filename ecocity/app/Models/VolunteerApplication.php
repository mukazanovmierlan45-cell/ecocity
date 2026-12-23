<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\ParticipationFormat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VolunteerApplication extends Model
{
    protected $fillable = ['name', 'email', 'phone', 'format', 'team_name', 'direction_id', 'comment', 'consented_at'];

    protected $attributes = ['status' => ApplicationStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'format' => ParticipationFormat::class,
            'status' => ApplicationStatus::class,
            'consented_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    public function direction(): BelongsTo
    {
        return $this->belongsTo(Direction::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(VolunteerApplicationSlot::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', ApplicationStatus::Pending);
    }

    public function isPending(): bool
    {
        return $this->status === ApplicationStatus::Pending;
    }
}

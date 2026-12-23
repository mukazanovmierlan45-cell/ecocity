<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RegistrationParticipant extends Model
{
    protected $fillable = ['event_registration_id', 'user_id', 'attended'];

    protected function casts(): array
    {
        return ['attended' => 'boolean'];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(EventRegistration::class, 'event_registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceLabel(): string
    {
        return match ($this->attended) {
            true => 'Присутствовал',
            false => 'Отсутствовал',
            null => 'Не отмечено',
        };
    }
}

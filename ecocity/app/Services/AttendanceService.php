<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Exceptions\BusinessRuleException;
use App\Models\Event;
use App\Models\RegistrationParticipant;
use Illuminate\Support\Facades\DB;

class AttendanceService
{
    public function __construct(private readonly StatisticsService $statistics, private readonly AuditLogger $audit) {}

    /** @param  list<int>  $presentIds  участники регистраций, отмеченные флажками */
    public function save(int $eventId, array $presentIds): void
    {
        DB::transaction(function () use ($eventId, $presentIds) {
            $event = Event::lockForUpdate()->findOrFail($eventId);

            if (! $event->attendanceEditable()) {
                throw BusinessRuleException::because('attendance_locked', ['days' => config('ecocity.attendance_edit_days')]);
            }

            // Чужие идентификаторы в запросе ни на что не влияют: берутся только участники этого мероприятия.
            $ids = $event->occupants()->pluck('registration_participants.id');
            $present = $ids->intersect($presentIds);

            RegistrationParticipant::whereIn('id', $present)->update(['attended' => true]);
            RegistrationParticipant::whereIn('id', $ids->diff($present))->update(['attended' => false]);

            $this->audit->log(AuditAction::AttendanceSaved, $event, new: ['present' => $present->count(), 'total' => $ids->count()]);
            $this->statistics->forget();
        });
    }
}

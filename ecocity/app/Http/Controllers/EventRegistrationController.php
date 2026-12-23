<?php

namespace App\Http\Controllers;

use App\Enums\RegistrationStatus;
use App\Http\Requests\AttendanceRequest;
use App\Http\Requests\ExcludeRegistrationRequest;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\AttendanceService;
use App\Services\EventRegistrationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EventRegistrationController extends Controller
{
    public function __construct(private readonly EventRegistrationService $registrations) {}

    public function store(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('register', $event);
        $this->registrations->register($event->id, $request->user());

        return $this->done($event, 'registration_confirmed');
    }

    public function waitlist(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('register', $event);
        $status = $this->registrations->joinWaitlist($event->id, $request->user());

        return $this->done($event, $status === RegistrationStatus::Waitlisted ? 'registration_waitlisted' : 'registration_confirmed');
    }

    public function destroy(Request $request, Event $event): RedirectResponse
    {
        $this->authorize('register', $event);
        $this->registrations->cancel($event->id, $request->user());

        return $this->done($event, 'registration_cancelled');
    }

    /** Маршрут связан (scopeBindings): регистрация другого мероприятия — 404. */
    public function exclude(ExcludeRegistrationRequest $request, Event $event, EventRegistration $registration): RedirectResponse
    {
        $this->authorize('manageRegistrations', $event);
        $this->registrations->exclude($registration, $request->validated('reason'));

        return $this->done($event, 'registration_excluded');
    }

    public function attendance(AttendanceRequest $request, Event $event, AttendanceService $attendance): RedirectResponse
    {
        $this->authorize('manageRegistrations', $event);
        $attendance->save($event->id, $request->presentIds());

        return $this->done($event, 'attendance_saved');
    }

    private function done(Event $event, string $message): RedirectResponse
    {
        return redirect()->route('events.show', $event)->with('success', __("messages.$message"));
    }
}

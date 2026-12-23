<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\ChangeEventStatusRequest;
use App\Http\Requests\EventListRequest;
use App\Http\Requests\EventRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventCatalog;
use App\Services\EventService;
use App\Services\EventStatusService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class EventController extends Controller
{
    public function index(EventListRequest $request, EventCatalog $catalog): View
    {
        $filters = $request->filters();
        $isAdmin = (bool) $request->user()?->isAdmin();

        return view('events.index', [
            'events' => $catalog->paginate($filters, $request->user()),
            'filters' => $filters,
            'directions' => Direction::orderBy('position')->pluck('name', 'id'),
            'statuses' => $isAdmin ? EventStatus::cases() : EventStatus::published(),
        ]);
    }

    public function show(Event $event): View
    {
        $this->authorize('view', $event);

        $event->load([
            'direction',
            'confirmedRegistrations' => fn ($query) => $query->with('team')->withCount('participants')->orderBy('confirmed_at'),
            'statusChanges' => fn ($query) => $query->with('user')->orderBy('created_at')->orderBy('id'),
        ])->loadCount(['occupants as occupied_count', 'waitlist']);

        return view('events.show', ['event' => $event]);
    }

    public function create(): View
    {
        $this->authorize('create', Event::class);

        return $this->form(new Event);
    }

    public function store(EventRequest $request, EventService $events): RedirectResponse
    {
        $this->authorize('create', Event::class);
        $event = $events->create($request->eventData(), $request->file('image'));

        return redirect()->route('events.show', $event)->with('success', __('messages.event_created'));
    }

    public function edit(Event $event): View
    {
        $this->authorize('update', $event);

        return $this->form($event);
    }

    public function update(EventRequest $request, Event $event, EventService $events): RedirectResponse
    {
        $this->authorize('update', $event);
        $events->update($event->id, $request->integer('version'), $request->eventData(), $request->file('image'), $request->boolean('remove_image'));

        return redirect()->route('events.show', $event)->with('success', __('messages.event_updated'));
    }

    public function destroy(Event $event, EventService $events): RedirectResponse
    {
        $this->authorize('delete', $event);
        $events->delete($event->id);

        return redirect()->route('events.index')->with('success', __('messages.event_deleted'));
    }

    public function status(ChangeEventStatusRequest $request, Event $event, EventStatusService $statuses): RedirectResponse
    {
        $this->authorize('changeStatus', $event);
        $statuses->change($event->id, $request->status(), $request->user(), $request->validated('comment'));

        return redirect()->route('events.show', $event)
            ->with('success', __('messages.event_status_changed', ['status' => $request->status()->label()]));
    }

    private function form(Event $event): View
    {
        return view('events.form', [
            'event' => $event,
            'directions' => Direction::orderBy('position')->pluck('name', 'id'),
            'locked' => $event->exists && EventService::hasLockedFields($event->status),
        ]);
    }
}

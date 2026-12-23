<?php

namespace App\Http\Controllers;

use App\Enums\EventStatus;
use App\Http\Requests\EventListRequest;
use App\Models\Direction;
use App\Models\Event;
use App\Services\EventCatalog;
use Illuminate\Contracts\View\View;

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
        ])->loadCount(['occupants as occupied_count', 'waitlist']);

        return view('events.show', ['event' => $event]);
    }
}

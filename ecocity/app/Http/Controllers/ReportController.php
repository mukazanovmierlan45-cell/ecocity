<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\ReportRequest;
use App\Models\Event;
use App\Services\AuditLogger;
use App\Services\CsvExport;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private readonly ReportService $reports) {}

    public function index(ReportRequest $request): View
    {
        $this->authorize('view-reports');
        $period = $request->filters();

        return view('reports.index', [
            'directions' => $this->reports->directions($period),
            'volunteers' => $this->reports->topVolunteers($period),
            'events' => $this->reports->events($period),
            'filters' => $period,
        ]);
    }

    public function event(Event $event): View
    {
        $this->authorize('view-reports');

        return view('reports.event', $this->reports->event($event));
    }

    public function export(Event $event, CsvExport $csv, AuditLogger $audit): StreamedResponse
    {
        $this->authorize('view-reports');
        $audit->log(AuditAction::Export, $event, new: ['file' => "event-{$event->id}.csv"]);

        return $csv->download("event-{$event->id}.csv", ReportService::EVENT_HEADINGS, $this->reports->eventRows($event));
    }
}

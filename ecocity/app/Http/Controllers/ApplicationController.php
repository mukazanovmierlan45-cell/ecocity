<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Http\Requests\ApplicationListRequest;
use App\Http\Requests\RejectApplicationRequest;
use App\Models\VolunteerApplication;
use App\Services\VolunteerApplicationService;
use App\Support\Text;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    private const PER_PAGE = 15;

    public function index(ApplicationListRequest $request): View
    {
        $this->authorize('viewAny', VolunteerApplication::class);

        $filters = $request->filters() + ['status' => ApplicationStatus::Pending->value];

        $applications = VolunteerApplication::query()
            ->with('direction')
            ->when($filters['status'] !== 'all', fn ($query) => $query->where('status', $filters['status']))
            ->when($filters['q'] ?? null, fn ($query, $text) => $query->where(fn ($or) => $or
                ->where('name', 'like', Text::like($text))
                ->orWhere('email', 'like', Text::like($text))))
            ->orderBy('created_at')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('applications.index', compact('applications', 'filters'));
    }

    public function show(VolunteerApplication $application): View
    {
        $this->authorize('view', $application);

        return view('applications.show', ['application' => $application->load(['direction', 'slots', 'reviewer', 'user'])]);
    }

    public function approve(Request $request, VolunteerApplication $application, VolunteerApplicationService $applications): RedirectResponse
    {
        $this->authorize('review', $application);
        $warning = $applications->approve($application, $request->user());

        return redirect()->route('applications.show', $application)
            ->with('success', __('messages.application_approved', ['id' => $application->id]))
            ->with('warning', $warning);
    }

    public function reject(RejectApplicationRequest $request, VolunteerApplication $application, VolunteerApplicationService $applications): RedirectResponse
    {
        $this->authorize('review', $application);
        $applications->reject($application, $request->user(), $request->validated('reason'));

        return redirect()->route('applications.show', $application)
            ->with('success', __('messages.application_rejected', ['id' => $application->id]));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeamListRequest;
use App\Http\Requests\TeamRequest;
use App\Models\Team;
use App\Services\TeamDirectory;
use App\Services\TeamMembershipService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamController extends Controller
{
    public function index(TeamListRequest $request, TeamDirectory $directory): View
    {
        $this->authorize('viewAny', Team::class);
        $filters = $request->filters();

        return view('teams.index', ['teams' => $directory->paginate($filters, $request->user()), 'filters' => $filters]);
    }

    public function show(Request $request, Team $team, TeamDirectory $directory): View
    {
        $this->authorize('view', $team);

        return view('teams.show', $directory->details($team, $request->user()));
    }

    public function create(Request $request): View|RedirectResponse
    {
        $this->authorize('create', Team::class);

        if ($team = $request->user()->team()) {
            return redirect()->route('teams.show', $team)->with('error', __('messages.already_in_team', ['team' => $team->name]));
        }

        return view('teams.form', ['team' => new Team]);
    }

    public function store(TeamRequest $request, TeamMembershipService $memberships): RedirectResponse
    {
        $this->authorize('create', Team::class);
        $team = $memberships->create($request->user(), $request->validated());

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_created', ['team' => $team->name]));
    }

    public function edit(Team $team): View
    {
        $this->authorize('manage', $team);

        return view('teams.form', ['team' => $team]);
    }

    public function update(TeamRequest $request, Team $team, TeamMembershipService $memberships): RedirectResponse
    {
        $this->authorize('manage', $team);
        $memberships->update($team, $request->validated());

        return redirect()->route('teams.show', $team)->with('success', __('messages.team_updated'));
    }
}

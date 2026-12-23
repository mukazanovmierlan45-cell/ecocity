<?php

namespace App\Http\Controllers;

use App\Http\Requests\RejectJoinRequestRequest;
use App\Models\Team;
use App\Models\TeamJoinRequest;
use App\Services\TeamJoinRequestService;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Заявки на вступление. Маршруты связаны (scopeBindings): заявка чужой команды — 404.
 */
class TeamJoinRequestController extends Controller
{
    public function store(Request $request, Team $team, TeamJoinRequestService $requests): RedirectResponse
    {
        $this->authorize('view', $team);
        $this->authorize('join', $team);
        $requests->submit($request->user(), $team);

        return redirect()->route('teams.show', $team)->with('success', __('messages.join_request_sent', ['team' => $team->name]));
    }

    public function destroy(Request $request, Team $team, TeamJoinRequest $joinRequest, TeamJoinRequestService $requests): RedirectResponse
    {
        abort_unless($joinRequest->user_id === $request->user()->id, 404);
        $requests->withdraw($joinRequest);

        return redirect()->route('teams.show', $team)->with('success', __('messages.join_request_withdrawn'));
    }

    public function approve(Request $request, Team $team, TeamJoinRequest $joinRequest, TeamMembershipService $memberships): RedirectResponse
    {
        $this->authorize('manage', $team);
        $memberships->approve($joinRequest, $request->user());

        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.join_request_approved', ['user' => $joinRequest->user->name]));
    }

    public function reject(RejectJoinRequestRequest $request, Team $team, TeamJoinRequest $joinRequest, TeamMembershipService $memberships): RedirectResponse
    {
        $this->authorize('manage', $team);
        $memberships->reject($joinRequest, $request->user(), $request->validated('comment'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.join_request_rejected'));
    }
}

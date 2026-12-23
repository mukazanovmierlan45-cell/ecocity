<?php

namespace App\Http\Controllers;

use App\Http\Requests\TransferCaptaincyRequest;
use App\Models\Team;
use App\Models\User;
use App\Services\TeamMembershipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Состав команды: выход, исключение, передача капитанства.
 */
class TeamMemberController extends Controller
{
    public function __construct(private readonly TeamMembershipService $memberships) {}

    public function leave(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('leave', $team);
        $this->memberships->leave($request->user());

        return redirect()->route('teams.index')->with('success', __('messages.team_left'));
    }

    public function destroy(Request $request, Team $team, User $user): RedirectResponse
    {
        $this->authorize('removeMember', $team);
        $this->memberships->removeMember($team, $user, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.member_removed', ['user' => $user->name]));
    }

    public function transfer(TransferCaptaincyRequest $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $this->memberships->transferCaptaincy($team, $request->user(), $request->integer('user_id'));

        return redirect()->route('teams.show', $team)->with('success', __('messages.captain_transferred'));
    }
}

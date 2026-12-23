<?php

namespace App\Http\Controllers;

use App\Models\Team;
use App\Models\TeamInvite;
use App\Services\TeamInviteService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TeamInviteController extends Controller
{
    public function __construct(private readonly TeamInviteService $invites) {}

    public function store(Request $request, Team $team): RedirectResponse
    {
        $this->authorize('manage', $team);
        $token = $this->invites->create($team, $request->user());

        // Ссылка живёт один запрос: после обновления страницы её уже не увидеть.
        return redirect()->route('teams.show', $team)
            ->with('success', __('messages.invite_created'))
            ->with('invite_url', route('invites.show', $token));
    }

    public function destroy(Team $team, TeamInvite $invite): RedirectResponse
    {
        $this->authorize('manage', $team);
        $this->invites->revoke($invite);

        return redirect()->route('teams.show', $team)->with('success', __('messages.invite_revoked'));
    }

    public function show(Request $request, string $token): View
    {
        abort_if((bool) $request->user()?->isAdmin(), 403);
        $invite = $this->invites->find($token);

        // После входа или регистрации гость вернётся на эту же страницу.
        if (! $request->user()) {
            $request->session()->put('url.intended', route('invites.show', $token));
        }

        return view('invites.show', [
            'token' => $token,
            'team' => $invite->team->load('captainMembership.user')->loadCount('activeMemberships as members_count'),
            'currentTeam' => $request->user()?->team(),
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        abort_if($request->user()->isAdmin(), 403);
        $team = $this->invites->accept($token, $request->user());

        return redirect()->route('teams.show', $team)->with('success', __('messages.invite_accepted', ['team' => $team->name]));
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateProfileRequest;
use App\Services\AccountService;
use App\Services\ParticipationHistory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request, ParticipationHistory $history): View
    {
        $user = $request->user()->load(['activeMembership.team', 'volunteerApplication' => ['direction', 'slots']]);

        return view('profile.show', ['user' => $user, ...$history->of($user)]);
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', ['user' => $request->user()]);
    }

    public function update(UpdateProfileRequest $request, AccountService $accounts): RedirectResponse
    {
        $accounts->updateProfile($request->user(), $request->validated());

        return redirect()->route('profile.show')->with('success', __('messages.profile_updated'));
    }
}

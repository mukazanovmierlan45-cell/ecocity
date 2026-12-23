<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegisterRequest;
use App\Services\AccountService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, AccountService $accounts): RedirectResponse
    {
        Auth::login($accounts->register($request->validated()));
        $request->session()->regenerate();

        return redirect()->intended('/teams')->with('success', __('messages.registered'));
    }
}

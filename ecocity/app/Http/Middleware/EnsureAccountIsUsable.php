<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Завершает сеанс заблокированного пользователя и не пускает дальше страницы
 * смены пароля того, кто вошёл с временным паролем.
 */
class EnsureAccountIsUsable
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user?->is_blocked) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', __('messages.user_blocked'));
        }

        if ($user?->must_change_password && ! $request->routeIs('profile.password.*', 'logout')) {
            return redirect()->route('profile.password.edit')->with('warning', __('messages.must_change_password'));
        }

        return $next($request);
    }
}

<?php

namespace App\Services;

use App\Enums\AuditAction;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthenticationService
{
    private const LOCK_SECONDS = 60;

    /** Неудачные попытки копятся 15 минут, иначе медленный перебор не ограничивается. */
    private const ATTEMPTS_WINDOW = 900;

    public function __construct(private readonly AuditLogger $audit) {}

    /** @throws ValidationException */
    public function login(string $email, string $password, bool $remember, string $ip): User
    {
        $attemptsKey = "login-attempts:$email|$ip";
        $lockKey = "login-lock:$email|$ip";

        if (RateLimiter::tooManyAttempts($lockKey, 1)) {
            $this->fail('too_many_attempts', ['seconds' => max(1, RateLimiter::availableIn($lockKey))]);
        }

        if (! Auth::validate(compact('email', 'password'))) {
            $this->audit->log(AuditAction::LoginFailed, new: ['email' => $email]);

            // Блокировка отсчитывается от последней попытки, а не от первой.
            if (RateLimiter::hit($attemptsKey, self::ATTEMPTS_WINDOW) >= config('ecocity.login_max_attempts')) {
                RateLimiter::hit($lockKey, self::LOCK_SECONDS);
                RateLimiter::clear($attemptsKey);
            }

            $this->fail('invalid_credentials');
        }

        /** @var User $user */
        $user = Auth::getLastAttempted();

        if ($user->is_blocked) {
            $this->audit->log(AuditAction::LoginFailed, $user, new: ['email' => $email, 'blocked' => true]);
            $this->fail('user_blocked');
        }

        RateLimiter::clear($attemptsKey);
        Auth::login($user, $remember);
        $this->audit->log(AuditAction::Login, $user);

        return $user;
    }

    /** @param  array<string, mixed>  $replace */
    private function fail(string $message, array $replace = []): never
    {
        throw ValidationException::withMessages(['email' => __("messages.$message", $replace)]);
    }
}

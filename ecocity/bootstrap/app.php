<?php

use App\Http\Middleware\EnsureAccountIsUsable;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);
        $middleware->authenticateSessions();
        $middleware->web(append: EnsureAccountIsUsable::class);
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Уникальные индексы — последний рубеж при одновременных запросах.
        $exceptions->dontReport(UniqueConstraintViolationException::class);
        $exceptions->render(fn (UniqueConstraintViolationException $e) => back()
            ->withInput(request()->except('password', 'password_confirmation', 'current_password'))
            ->with('error', __('messages.duplicate_record')));
    })->create();

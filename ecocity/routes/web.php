<?php

use App\Http\Controllers\AboutController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventRegistrationController;
use App\Http\Controllers\FallbackController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TeamInviteController;
use App\Http\Controllers\TeamJoinRequestController;
use App\Http\Controllers\TeamMemberController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VolunteerController;
use Illuminate\Support\Facades\Route;

// Публичный сайт
Route::get('/', HomeController::class)->name('home');
Route::get('/about', AboutController::class)->name('about');
Route::get('/volunteer', [VolunteerController::class, 'show'])->name('volunteer');
Route::get('/events', [EventController::class, 'index'])->name('events.index');
Route::get('/events/{event}', [EventController::class, 'show'])->name('events.show')->whereNumber('event');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/invite/{token}', [TeamInviteController::class, 'show'])->name('invites.show');

// Только для гостей
Route::middleware('guest')->group(function () {
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::post('/volunteer', [VolunteerController::class, 'store'])->name('volunteer.store');
    Route::get('/volunteer/thanks', [VolunteerController::class, 'thanks'])->name('volunteer.thanks');
});

// Для вошедших пользователей
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/edit', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profile/password', [PasswordController::class, 'edit'])->name('profile.password.edit');
    Route::put('/profile/password', [PasswordController::class, 'update'])->name('profile.password.update');

    Route::get('/events/new', [EventController::class, 'create'])->name('events.create');
    Route::post('/events', [EventController::class, 'store'])->name('events.store');

    Route::prefix('/events/{event}')->whereNumber('event')->name('events.')->group(function () {
        Route::get('/edit', [EventController::class, 'edit'])->name('edit');
        Route::put('/', [EventController::class, 'update'])->name('update');
        Route::delete('/', [EventController::class, 'destroy'])->name('destroy');
        Route::post('/status', [EventController::class, 'status'])->name('status');
        Route::post('/registration', [EventRegistrationController::class, 'store'])->name('registration.store');
        Route::delete('/registration', [EventRegistrationController::class, 'destroy'])->name('registration.destroy');
        Route::post('/waitlist', [EventRegistrationController::class, 'waitlist'])->name('waitlist.store');
        Route::post('/registrations/{registration}/exclude', [EventRegistrationController::class, 'exclude'])->name('registrations.exclude')->scopeBindings();
        Route::put('/attendance', [EventRegistrationController::class, 'attendance'])->name('attendance');
    });

    Route::get('/teams', [TeamController::class, 'index'])->name('teams.index');
    Route::get('/teams/new', [TeamController::class, 'create'])->name('teams.create');
    Route::post('/teams', [TeamController::class, 'store'])->name('teams.store');
    Route::post('/invite/{token}', [TeamInviteController::class, 'accept'])->name('invites.accept');

    // scopeBindings: вложенная запись должна принадлежать команде из адреса.
    Route::prefix('/teams/{team}')->whereNumber('team')->name('teams.')->scopeBindings()->group(function () {
        Route::get('/', [TeamController::class, 'show'])->name('show');
        Route::get('/edit', [TeamController::class, 'edit'])->name('edit');
        Route::put('/', [TeamController::class, 'update'])->name('update');
        Route::post('/leave', [TeamMemberController::class, 'leave'])->name('leave');
        Route::post('/captain', [TeamMemberController::class, 'transfer'])->name('captain');
        Route::delete('/members/{user}', [TeamMemberController::class, 'destroy'])->name('members.destroy')->withoutScopedBindings();
        Route::post('/requests', [TeamJoinRequestController::class, 'store'])->name('requests.store');
        Route::delete('/requests/{joinRequest}', [TeamJoinRequestController::class, 'destroy'])->name('requests.destroy');
        Route::post('/requests/{joinRequest}/approve', [TeamJoinRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{joinRequest}/reject', [TeamJoinRequestController::class, 'reject'])->name('requests.reject');
        Route::post('/invites', [TeamInviteController::class, 'store'])->name('invites.store');
        Route::delete('/invites/{invite}', [TeamInviteController::class, 'destroy'])->name('invites.destroy');
    });

    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/read', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read')->whereUuid('notification');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/export.csv', [UserController::class, 'export'])->name('users.export');
    Route::post('/users/{user}/block', [UserController::class, 'block'])->name('users.block')->whereNumber('user');
    Route::post('/users/{user}/unblock', [UserController::class, 'unblock'])->name('users.unblock')->whereNumber('user');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/events/{event}', [ReportController::class, 'event'])->name('reports.event')->whereNumber('event');
    Route::get('/reports/events/{event}.csv', [ReportController::class, 'export'])->name('reports.event.export')->whereNumber('event');

    Route::get('/audit', AuditController::class)->name('audit.index');

    Route::get('/applications', [ApplicationController::class, 'index'])->name('applications.index');
    Route::get('/applications/{application}', [ApplicationController::class, 'show'])->name('applications.show')->whereNumber('application');
    Route::post('/applications/{application}/approve', [ApplicationController::class, 'approve'])->name('applications.approve')->whereNumber('application');
    Route::post('/applications/{application}/reject', [ApplicationController::class, 'reject'])->name('applications.reject')->whereNumber('application');
});

Route::fallback(FallbackController::class);

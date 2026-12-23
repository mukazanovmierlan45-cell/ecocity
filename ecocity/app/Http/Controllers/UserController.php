<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Http\Requests\BlockUserRequest;
use App\Http\Requests\UserListRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\CsvExport;
use App\Services\UserBlockingService;
use App\Services\UserDirectory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function index(UserListRequest $request, UserDirectory $directory): View
    {
        $this->authorize('viewAny', User::class);
        $filters = $request->filters();

        return view('users.index', ['users' => $directory->paginate($filters), 'filters' => $filters]);
    }

    public function export(UserListRequest $request, UserDirectory $directory, CsvExport $csv, AuditLogger $audit): StreamedResponse
    {
        $this->authorize('viewAny', User::class);
        $filters = $request->filters();
        $audit->log(AuditAction::Export, new: ['file' => 'users.csv', ...$filters]);

        return $csv->download('users.csv', UserDirectory::HEADINGS, $directory->rows($filters));
    }

    public function block(BlockUserRequest $request, User $user, UserBlockingService $blocking): RedirectResponse
    {
        $this->authorize('block', $user);
        $blocking->block($user->id, $request->validated('reason'));

        return back()->with('success', __('messages.block_done', ['user' => $user->name]));
    }

    public function unblock(User $user, UserBlockingService $blocking): RedirectResponse
    {
        $this->authorize('block', $user);
        $blocking->unblock($user->id);

        return back()->with('success', __('messages.unblock_done', ['user' => $user->name]));
    }
}

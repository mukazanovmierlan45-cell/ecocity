<?php

namespace App\Http\Controllers;

use App\Http\Requests\AuditListRequest;
use App\Models\AuditLog;
use App\Services\AuditJournal;
use Illuminate\Contracts\View\View;

class AuditController extends Controller
{
    public function __invoke(AuditListRequest $request, AuditJournal $journal): View
    {
        $this->authorize('viewAny', AuditLog::class);
        $filters = $request->filters();

        return view('audit.index', ['records' => $journal->paginate($filters), 'filters' => $filters]);
    }
}

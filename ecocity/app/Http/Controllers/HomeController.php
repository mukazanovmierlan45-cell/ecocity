<?php

namespace App\Http\Controllers;

use App\Services\EventCatalog;
use App\Services\StatisticsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __invoke(Request $request, EventCatalog $catalog, StatisticsService $statistics): View
    {
        $user = $request->user();
        $team = $user?->team();

        return view('home', [
            'user' => $user,
            'team' => $team,
            'nextEvent' => $team ? $catalog->nextForTeam($team) : null,
            'events' => $catalog->upcoming(),
            'totals' => $statistics->totals(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Direction;
use App\Services\StatisticsService;
use Illuminate\Contracts\View\View;

class AboutController extends Controller
{
    public function __invoke(StatisticsService $statistics): View
    {
        return view('about', [
            'directions' => Direction::withCount(['events' => fn ($query) => $query->published()])->orderBy('position')->get(),
            'totals' => $statistics->totals(),
        ]);
    }
}

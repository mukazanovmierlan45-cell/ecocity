<?php

namespace App\Http\Controllers;

use App\Enums\ParticipationFormat;
use App\Enums\TimeSlot;
use App\Http\Requests\VolunteerApplicationRequest;
use App\Models\Direction;
use App\Services\VolunteerApplicationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VolunteerController extends Controller
{
    public function show(): View
    {
        return view('volunteer.show', [
            'directions' => Direction::orderBy('position')->pluck('name', 'id'),
            'formats' => ParticipationFormat::cases(),
            'slots' => TimeSlot::cases(),
        ]);
    }

    public function store(VolunteerApplicationRequest $request, VolunteerApplicationService $applications): RedirectResponse
    {
        $number = $request->isTrapped()
            ? $applications->decoyNumber()
            : $applications->submit($request->validated(), $request->ip());

        // Обычное значение сессии, а не flash: номер не пропадёт при обновлении страницы.
        $request->session()->put('application_number', $number);

        return redirect()->route('volunteer.thanks');
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $number = $request->session()->get('application_number');

        return $number
            ? view('volunteer.thanks', ['number' => $number])
            : redirect()->route('volunteer');
    }
}

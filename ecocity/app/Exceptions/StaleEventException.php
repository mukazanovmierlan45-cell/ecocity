<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\RedirectResponse;

/**
 * Мероприятие изменили, пока форма была открыта. Форма показывается снова с
 * введёнными значениями и актуальной версией записи.
 */
class StaleEventException extends Exception
{
    public function report(): bool
    {
        return true;
    }

    public function render(): RedirectResponse
    {
        return redirect()->route('events.edit', request()->route('event'))
            ->withInput(request()->except('version', 'image'))
            ->with('error', __('messages.event_stale'))
            ->with('stale', true);
    }
}

<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\Response;

/**
 * Приглашение не найдено, просрочено, отозвано или исчерпано. Причина намеренно
 * не раскрывается.
 */
class InviteUnavailableException extends Exception
{
    public function report(): bool
    {
        return true;
    }

    public function render(): Response
    {
        return response()->view('invites.unavailable', status: 404);
    }
}

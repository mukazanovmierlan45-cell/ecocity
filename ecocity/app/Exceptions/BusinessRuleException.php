<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\RedirectResponse;

/**
 * Операция запрещена бизнес-правилом. Пользователь возвращается на прежнюю
 * страницу и видит причину; транзакция при этом откатывается.
 */
class BusinessRuleException extends Exception
{
    /** @param  array<string, mixed>  $replace */
    public static function because(string $key, array $replace = []): self
    {
        return new self(__("messages.$key", $replace));
    }

    public function report(): bool
    {
        return true; // ожидаемая ситуация, в лог ошибок не попадает
    }

    public function render(): RedirectResponse
    {
        return back()->withInput(request()->except('password', 'password_confirmation', 'current_password'))
            ->with('error', $this->getMessage());
    }
}

<?php

namespace App\Support;

/**
 * Нормализация и отображение номеров телефона.
 */
class Phone
{
    /** Приводит номер к виду +77011234567 или возвращает null, если это не номер. */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        if (! preg_match('/^(\+7|7|8)[\s()-]*(?:\d[\s()-]*){10}$/', $value)) {
            return null;
        }

        return '+7'.substr(self::digits($value), 1);
    }

    /** +77011234567 → +7 (701) 123-45-67 */
    public static function format(?string $phone): string
    {
        return preg_replace('/^\+7(\d{3})(\d{3})(\d{2})(\d{2})$/', '+7 ($1) $2-$3-$4', (string) $phone);
    }

    /** Цифры для поиска по подстроке; ведущая 8 заменяется на 7, как при хранении. */
    public static function searchDigits(string $value): ?string
    {
        if (! preg_match('/^[\d\s()+-]+$/', $value)) {
            return null;
        }

        $digits = self::digits($value);

        if ($digits === '') {
            return null;
        }

        return strlen($digits) === 11 && $digits[0] === '8' ? '7'.substr($digits, 1) : $digits;
    }

    private static function digits(string $value): string
    {
        return preg_replace('/\D/', '', $value);
    }
}

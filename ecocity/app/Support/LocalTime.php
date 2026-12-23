<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Перевод дат между UTC (база данных) и часовым поясом пользователя.
 */
class LocalTime
{
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public static function zone(): string
    {
        return config('ecocity.display_timezone');
    }

    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(self::zone());
    }

    public static function dateTime(?CarbonInterface $date): string
    {
        return self::format($date, 'd.m.Y H:i');
    }

    public static function date(?CarbonInterface $date): string
    {
        return self::format($date, 'd.m.Y');
    }

    public static function time(?CarbonInterface $date): string
    {
        return self::format($date, 'H:i');
    }

    /** Значение для поля datetime-local. */
    public static function input(?CarbonInterface $date): string
    {
        return self::format($date, self::INPUT_FORMAT);
    }

    /** Разбирает значение поля datetime-local и возвращает момент в UTC. */
    public static function parse(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!'.self::INPUT_FORMAT, $value, self::zone())->utc();
    }

    public static function startOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::zone())->startOfDay()->utc();
    }

    public static function endOfDay(string $date): CarbonImmutable
    {
        return CarbonImmutable::parse($date, self::zone())->endOfDay()->utc();
    }

    private static function format(?CarbonInterface $date, string $format): string
    {
        return $date ? $date->copy()->setTimezone(self::zone())->format($format) : '';
    }
}

<?php

namespace App\Support;

/**
 * Небольшие операции над строками.
 */
class Text
{
    /** Убирает теги и лишние пробелы, обрезает по границе слова и добавляет «…». */
    public static function excerpt(string $text, int $limit): string
    {
        $text = self::squish(strip_tags($text));

        if (mb_strlen($text) <= $limit) {
            return $text;
        }

        $cut = mb_substr($text, 0, $limit);
        $space = mb_strrpos($cut, ' ');

        // Без пробела в пределах лимита границы слова нет, поэтому режем по символу.
        $cut = $space ? mb_substr($cut, 0, $space) : mb_substr($cut, 0, $limit - 1);

        return rtrim($cut, " \t\n,.;:!?—–-").'…';
    }

    public static function squish(?string $text): string
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $text));
    }

    /** Экранирует спецсимволы LIKE и оборачивает строку в %. */
    public static function like(string $value): string
    {
        return '%'.addcslashes($value, '\\%_').'%';
    }
}

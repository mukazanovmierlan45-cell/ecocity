<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Потоковая выгрузка CSV для Excel: UTF-8 с BOM, разделитель «;».
 */
class CsvExport
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|int|null>>  $rows
     */
    public function download(string $filename, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows) {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\u{FEFF}");
            fputcsv($output, $headings, ';', escape: '');

            foreach ($rows as $row) {
                fputcsv($output, array_map($this->safe(...), $row), ';', escape: '');
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Excel выполняет ячейки, которые начинаются с этих символов, как формулы.
     * Апостроф превращает их в текст. Телефон в нашем формате безопасен.
     */
    private function safe(string|int|null $value): string|int|null
    {
        $dangerous = is_string($value)
            && preg_match('/^[=+\-@\t\r]/', $value)
            && ! preg_match('/^\+7 \(\d{3}\) \d{3}-\d{2}-\d{2}$/', $value);

        return $dangerous ? "'".$value : $value;
    }
}

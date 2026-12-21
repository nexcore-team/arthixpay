<?php

namespace App\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

class Csv
{
    /**
     * @param  list<string>  $headings
     * @param  iterable<list<string|null>>  $rows
     */
    public static function download(string $name, array $headings, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headings, $rows): void {
            $file = fopen('php://output', 'w');
            fputcsv($file, $headings, escape: '');

            foreach ($rows as $row) {
                fputcsv($file, array_map(self::safe(...), $row), escape: '');
            }

            fclose($file);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops a spreadsheet from running text typed by a customer as a formula. Plain numbers stay numbers. */
    private static function safe(?string $value): string
    {
        $value ??= '';

        return ! is_numeric($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}

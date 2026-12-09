<?php

namespace App\Support;

use Closure;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * CSV downloads for admin exports: UTF-8 BOM (Excel), one header row, and every cell neutralised
 * against spreadsheet formula injection.
 */
final class CsvExport
{
    /**
     * @param  list<string>  $header
     * @param  iterable<mixed>  $records
     * @param  Closure(mixed): list<string|int|float|null>  $toRow
     */
    public static function download(string $filename, array $header, iterable $records, Closure $toRow): StreamedResponse
    {
        return response()->streamDownload(function () use ($header, $records, $toRow): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $header);

            foreach ($records as $record) {
                fputcsv($output, array_map(fn ($value): string => self::safeCell((string) $value), $toRow($record)));
            }

            fclose($output);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Prefixes cells starting with = + - @ tab or CR so spreadsheets treat them as text.
     */
    public static function safeCell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}

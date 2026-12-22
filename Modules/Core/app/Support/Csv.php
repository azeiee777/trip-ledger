<?php

namespace Modules\Core\Support;

use Symfony\Component\HttpFoundation\StreamedResponse;

/** Spreadsheet downloads that open cleanly in Excel and cannot run formulas. */
final class Csv
{
    /**
     * Spreadsheet apps run cells starting with these characters as formulas.
     * Plain numbers stay numbers, so amounts can still be added up.
     */
    public static function cell(mixed $value): string
    {
        $text = (string) $value;

        if (is_numeric($text)) {
            return $text;
        }

        return preg_match('/^[=+\-@\t\r]/', $text) ? "'".$text : $text;
    }

    /** @param  iterable<array<int, mixed>>  $rows  the first row is the header */
    public static function download(string $filename, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // lets Excel detect UTF-8

            foreach ($rows as $row) {
                fputcsv($out, array_map(self::cell(...), $row), escape: '');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** A file name made from user text, safe on every system. */
    public static function filename(string $text, string $fallback): string
    {
        return trim(preg_replace('/[^A-Za-z0-9\-]+/', '_', $text), '_') ?: $fallback;
    }
}

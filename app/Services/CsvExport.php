<?php

namespace App\Services;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * UTF-8 CSV with BOM (opens correctly in Excel with Arabic text) and
 * protection against spreadsheet formula injection.
 */
class CsvExport
{
    /**
     * @param  iterable<array<int,mixed>>  $rows
     */
    public static function download(string $filename, array $headers, iterable $rows, string $auditAction, array $auditContext = []): StreamedResponse
    {
        Audit::log($auditAction, null, $auditContext + ['filename' => $filename]);

        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map([self::class, 'cell'], $headers));
            foreach ($rows as $row) {
                fputcsv($out, array_map([self::class, 'cell'], $row));
            }
            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);
    }

    public static function cell(mixed $value): string
    {
        $value = is_bool($value) ? ($value ? '1' : '0') : (string) ($value ?? '');
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            $value = "'" . $value;
        }

        return $value;
    }
}

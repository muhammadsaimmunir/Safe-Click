<?php

namespace App\Modules\Transfer\Exporters;

use App\Modules\Transfer\Contracts\ReportExporterInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Memory-safe streaming UTF-8 CSV exporter with spreadsheet formula-injection neutralization (FR-18, BR-09).
 */
final class CsvReportExporter implements ReportExporterInterface
{
    public static function sanitizeCell(mixed $value): string
    {
        $text = (string) ($value ?? '');
        $trimmedLeft = ltrim($text, " \t\r\n\0\x0B");

        if ($text !== '' && (
            in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true)
            || ($trimmedLeft !== '' && in_array($trimmedLeft[0], ['=', '+', '-', '@'], true))
        )) {
            return "'".$text;
        }

        return $text;
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows): void {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, array_map(self::sanitizeCell(...), $headers));

            foreach ($rows as $row) {
                fputcsv($handle, array_map(self::sanitizeCell(...), $row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

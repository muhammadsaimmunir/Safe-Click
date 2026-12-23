<?php

namespace App\Modules\Transfer\Exporters;

use App\Modules\Transfer\Contracts\ReportExporterInterface;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Optional XLSX report adapter backed by PhpSpreadsheet when installed on target hosting (FR-18).
 */
final class XlsxReportExporter implements ReportExporterInterface
{
    public static function isSupported(): bool
    {
        return class_exists(Spreadsheet::class) && class_exists(Xlsx::class);
    }

    public static function sanitizeCell(mixed $value): string
    {
        return CsvReportExporter::sanitizeCell($value);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function stream(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        if (! self::isSupported()) {
            throw new RuntimeException('XLSX export requires PhpSpreadsheet, which is not installed in this environment.');
        }

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $rowIndex = 1;
        foreach (array_values($headers) as $colIdx => $header) {
            $sheet->setCellValue([$colIdx + 1, $rowIndex], self::sanitizeCell($header));
        }

        foreach ($rows as $row) {
            $rowIndex++;
            foreach (array_values($row) as $colIdx => $cell) {
                $sheet->setCellValue([$colIdx + 1, $rowIndex], self::sanitizeCell($cell));
            }
        }

        return response()->streamDownload(function () use ($spreadsheet): void {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}

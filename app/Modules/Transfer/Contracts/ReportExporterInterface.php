<?php

namespace App\Modules\Transfer\Contracts;

use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Contract for formula-safe tabular report generation across CSV and optional XLSX adapters (FR-18).
 */
interface ReportExporterInterface
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function stream(string $filename, array $headers, iterable $rows): StreamedResponse;

    public static function sanitizeCell(mixed $value): string;
}

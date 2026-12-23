<?php

namespace App\Modules\Transfer\Parsers;

use App\Modules\Transfer\Contracts\QuestionImportParserInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Native PHP UTF-8 CSV parser requiring zero external spreadsheet dependencies.
 */
final class CsvQuestionImportParser implements QuestionImportParserInterface
{
    private const REQUIRED_HEADERS = [
        'subject',
        'domain',
        'topic',
        'difficulty',
        'question_text',
        'marks',
    ];

    public function parse(string $absolutePath): array
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new InvalidArgumentException('Uploaded file could not be read.');
        }

        $rawBytes = file_get_contents($absolutePath);
        if ($rawBytes === false || trim($rawBytes) === '') {
            throw new InvalidArgumentException('The uploaded CSV file is empty.');
        }

        // Reject binary payloads or invalid UTF-8 sequences
        if (str_contains($rawBytes, "\0") || ! mb_check_encoding($rawBytes, 'UTF-8')) {
            throw new InvalidArgumentException('File encoding must be valid UTF-8 text.');
        }

        // Strip UTF-8 BOM if present
        $rawBytes = preg_replace('/^\xEF\xBB\xBF/', '', $rawBytes) ?? $rawBytes;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $rawBytes);
        rewind($handle);

        $headerRow = fgetcsv($handle);
        if (! is_array($headerRow) || $headerRow === []) {
            fclose($handle);
            throw new InvalidArgumentException('CSV header row is missing.');
        }

        $headers = array_map(
            fn ($h) => Str::snake(Str::lower(trim((string) $h))),
            $headerRow
        );

        foreach (self::REQUIRED_HEADERS as $required) {
            if (! in_array($required, $headers, true)) {
                fclose($handle);
                throw new InvalidArgumentException("Missing required CSV column: {$required}.");
            }
        }

        $rows = [];
        $rowNumber = 1;

        while (($values = fgetcsv($handle)) !== false) {
            $rowNumber++;

            // Skip completely blank lines
            $nonEmpty = array_filter($values, fn ($v) => trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $col) {
                if ($col === '') {
                    continue;
                }
                $assoc[$col] = trim((string) ($values[$idx] ?? ''));
            }

            $rows[] = [
                'row_no' => $rowNumber,
                'data' => $assoc,
            ];
        }

        fclose($handle);

        if ($rows === []) {
            throw new InvalidArgumentException('The CSV file contains headers but no question rows.');
        }

        return $rows;
    }
}

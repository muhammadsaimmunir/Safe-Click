<?php

namespace App\Modules\Transfer\Parsers;

use App\Modules\Transfer\Contracts\QuestionImportParserInterface;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Optional XLSX parser adapter backed by PhpSpreadsheet when installed on hosting (FR-06).
 */
final class XlsxQuestionImportParser implements QuestionImportParserInterface
{
    public static function isSupported(): bool
    {
        return class_exists(IOFactory::class);
    }

    public function parse(string $absolutePath): array
    {
        if (! self::isSupported()) {
            throw new RuntimeException('XLSX import requires PhpSpreadsheet, which is not installed in this environment. Please upload CSV.');
        }

        $spreadsheet = IOFactory::load($absolutePath);
        $sheetRows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);

        if ($sheetRows === [] || count($sheetRows) < 2) {
            throw new InvalidArgumentException('The XLSX worksheet contains no data rows.');
        }

        $headers = array_map(
            fn ($h) => Str::snake(Str::lower(trim((string) $h))),
            array_shift($sheetRows)
        );

        $rows = [];
        $rowNumber = 1;
        foreach ($sheetRows as $values) {
            $rowNumber++;
            $nonEmpty = array_filter($values, fn ($v) => trim((string) $v) !== '');
            if ($nonEmpty === []) {
                continue;
            }

            $assoc = [];
            foreach ($headers as $idx => $col) {
                if ($col !== '') {
                    $assoc[$col] = trim((string) ($values[$idx] ?? ''));
                }
            }
            $rows[] = ['row_no' => $rowNumber, 'data' => $assoc];
        }

        return $rows;
    }
}

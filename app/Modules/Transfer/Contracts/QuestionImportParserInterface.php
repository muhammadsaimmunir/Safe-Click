<?php

namespace App\Modules\Transfer\Contracts;

/**
 * Parses uploaded spreadsheet files into raw row arrays keyed by normalized column headers.
 */
interface QuestionImportParserInterface
{
    /**
     * @return list<array{row_no: int, data: array<string, string>}>
     */
    public function parse(string $absolutePath): array;
}

<?php

namespace App\Modules\QuestionBank\Domain;

/**
 * Supported question formats (FR-05).
 */
enum QuestionType: string
{
    case SingleMcq = 'single_mcq';
    case MultiMcq = 'multi_mcq';
    case ShortAnswer = 'short_answer';
    case LongAnswer = 'long_answer';

    public function label(): string
    {
        return match ($this) {
            self::SingleMcq => 'Single-Answer MCQ',
            self::MultiMcq => 'Multi-Select MCQ',
            self::ShortAnswer => 'Short Answer',
            self::LongAnswer => 'Long / Descriptive',
        };
    }

    public function isObjective(): bool
    {
        return $this === self::SingleMcq || $this === self::MultiMcq;
    }

    public function isWritten(): bool
    {
        return ! $this->isObjective();
    }
}

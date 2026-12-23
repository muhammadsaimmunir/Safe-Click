<?php

namespace App\Modules\Evaluation\Strategies;

use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\QuestionVersion;

/**
 * Dispatches objective evaluation cleanly to type-specific single-choice and multi-select strategies (FR-15).
 */
final class ExactMatchObjectiveMarkingStrategy implements ObjectiveMarkingStrategyInterface
{
    public function __construct(
        private readonly SingleChoiceMarkingStrategy $singleChoice = new SingleChoiceMarkingStrategy,
        private readonly MultiSelectMarkingStrategy $multiSelect = new MultiSelectMarkingStrategy,
    ) {}

    public function score(
        QuestionVersion $questionVersion,
        array $selectedOptionIds,
        float $maxMarks,
        float $negativeMarkingRatio = 0.0
    ): float {
        return match ($questionVersion->type) {
            QuestionType::SingleMcq => $this->singleChoice->score($questionVersion, $selectedOptionIds, $maxMarks, $negativeMarkingRatio),
            QuestionType::MultiMcq => $this->multiSelect->score($questionVersion, $selectedOptionIds, $maxMarks, $negativeMarkingRatio),
            default => 0.0,
        };
    }
}

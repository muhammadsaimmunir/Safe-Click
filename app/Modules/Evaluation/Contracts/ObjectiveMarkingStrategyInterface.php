<?php

namespace App\Modules\Evaluation\Contracts;

use App\Modules\QuestionBank\Models\QuestionVersion;

/**
 * Strategy contract for objective MCQ evaluation (FR-15, ADR-005).
 */
interface ObjectiveMarkingStrategyInterface
{
    /**
     * @param  list<int>  $selectedOptionIds
     */
    public function score(
        QuestionVersion $questionVersion,
        array $selectedOptionIds,
        float $maxMarks,
        float $negativeMarkingRatio = 0.0
    ): float;
}

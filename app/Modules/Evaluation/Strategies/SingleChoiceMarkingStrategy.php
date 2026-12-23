<?php

namespace App\Modules\Evaluation\Strategies;

use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\QuestionBank\Models\QuestionVersion;

/**
 * Evaluates single-answer MCQs with full marks for exact match, 0 for unanswered, and negative penalty when configured.
 */
final class SingleChoiceMarkingStrategy implements ObjectiveMarkingStrategyInterface
{
    public function score(
        QuestionVersion $questionVersion,
        array $selectedOptionIds,
        float $maxMarks,
        float $negativeMarkingRatio = 0.0
    ): float {
        $selected = array_values(array_unique(array_map('intval', $selectedOptionIds)));

        if ($selected === []) {
            return 0.0;
        }

        $correctIds = $questionVersion->options()
            ->where('is_correct', true)
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();

        if (count($selected) === 1 && count($correctIds) === 1 && $selected[0] === $correctIds[0]) {
            return round($maxMarks, 2);
        }

        if ($negativeMarkingRatio > 0) {
            return round(-1 * $maxMarks * $negativeMarkingRatio, 2);
        }

        return 0.0;
    }
}

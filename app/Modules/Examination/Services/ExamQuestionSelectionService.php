<?php

namespace App\Modules\Examination\Services;

use App\Models\User;
use App\Modules\Examination\Domain\SelectedQuestionItem;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\Examination\Strategies\ManualQuestionSelectionStrategy;
use App\Modules\Examination\Strategies\RuleBasedRandomSelectionStrategy;
use Illuminate\Support\Collection;

/**
 * Coordinates manual question pinning and rule-based random pool draws without duplicate items or silent shortfalls.
 */
final class ExamQuestionSelectionService
{
    public function __construct(
        private readonly ManualQuestionSelectionStrategy $manualStrategy,
        private readonly RuleBasedRandomSelectionStrategy $randomStrategy,
    ) {}

    /**
     * @param  array<int, array<string, mixed>>  $manualItems
     * @param  array<int, array<string, mixed>>  $rules
     * @return Collection<int, SelectedQuestionItem>
     */
    public function buildExamQuestionSet(User $owner, array $manualItems, array $rules): Collection
    {
        $selected = collect();
        $excludeQuestionIds = [];

        if ($manualItems !== []) {
            $manualSelected = $this->manualStrategy->select($owner, ['items' => $manualItems], $excludeQuestionIds);
            foreach ($manualSelected as $item) {
                $selected->push($item);
                $excludeQuestionIds[] = $item->questionId;
            }
        }

        foreach ($rules as $rule) {
            $ruleSelected = $this->randomStrategy->select($owner, $rule, $excludeQuestionIds);
            foreach ($ruleSelected as $item) {
                $selected->push($item);
                $excludeQuestionIds[] = $item->questionId;
            }
        }

        if ($selected->isEmpty()) {
            throw new InsufficientQuestionPoolException('At least one question or random pool rule must select questions.');
        }

        return $selected->values();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rules
     * @param  array<int, int>  $excludeQuestionIds
     * @return array<int, array{requested: int, available: int, sufficient: bool}>
     */
    public function inspectPoolAvailability(User $owner, array $rules, array $excludeQuestionIds = []): array
    {
        $summary = [];

        foreach ($rules as $index => $rule) {
            $requested = max(0, (int) ($rule['question_count'] ?? 0));
            $available = $this->randomStrategy->countEligible($owner, $rule, $excludeQuestionIds);

            $summary[$index] = [
                'requested' => $requested,
                'available' => $available,
                'sufficient' => $requested > 0 && $available >= $requested,
            ];
        }

        return $summary;
    }

    /**
     * @param  Collection<int, SelectedQuestionItem>  $items
     */
    public function computeTotalMarks(Collection $items): float
    {
        return round((float) $items->sum(fn (SelectedQuestionItem $item) => $item->marks), 2);
    }
}

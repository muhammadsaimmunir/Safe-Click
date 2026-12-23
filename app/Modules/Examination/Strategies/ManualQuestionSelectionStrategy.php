<?php

namespace App\Modules\Examination\Strategies;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Contracts\QuestionSelectionStrategyInterface;
use App\Modules\Examination\Domain\SelectedQuestionItem;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\QuestionBank\Models\Question;
use Illuminate\Support\Collection;

/**
 * Selects specific active teacher-owned questions pinned at their current immutable version.
 */
final class ManualQuestionSelectionStrategy implements QuestionSelectionStrategyInterface
{
    /**
     * @param  array<string, mixed>  $criteria  ['items' => [['question_id' => int, 'marks' => ?float], ...]]
     * @param  array<int, int>  $excludeQuestionIds
     * @return Collection<int, SelectedQuestionItem>
     */
    public function select(User $owner, array $criteria, array $excludeQuestionIds = []): Collection
    {
        $rawItems = (array) ($criteria['items'] ?? []);

        if ($rawItems === []) {
            return collect();
        }

        $requestedIds = [];
        $marksByQuestionId = [];

        foreach ($rawItems as $row) {
            $questionId = (int) ($row['question_id'] ?? 0);

            if ($questionId <= 0 || in_array($questionId, $excludeQuestionIds, true) || isset($marksByQuestionId[$questionId])) {
                continue;
            }

            $requestedIds[] = $questionId;
            $marksByQuestionId[$questionId] = isset($row['marks']) && $row['marks'] !== '' && $row['marks'] !== null
                ? round((float) $row['marks'], 2)
                : null;
        }

        if ($requestedIds === []) {
            return collect();
        }

        $questions = Question::query()
            ->with('currentVersion')
            ->whereIn('id', $requestedIds)
            ->where('status', 'active')
            ->whereNotNull('current_version_id')
            ->when(! $owner->hasRole(UserRole::Admin), fn ($q) => $q->where('created_by', $owner->id))
            ->get()
            ->keyBy('id');

        if ($questions->count() !== count($requestedIds)) {
            throw new InsufficientQuestionPoolException(
                'One or more manually selected questions are archived, missing, or outside your Question Bank.',
                count($requestedIds),
                $questions->count(),
            );
        }

        $selected = collect();

        foreach ($requestedIds as $questionId) {
            $question = $questions->get($questionId);
            $version = $question->currentVersion;
            $marks = $marksByQuestionId[$questionId] ?? (float) $version->marks;

            if ($marks <= 0) {
                throw new InsufficientQuestionPoolException("Question #{$questionId} must carry positive marks.");
            }

            $selected->push(new SelectedQuestionItem(
                questionId: $question->id,
                questionVersionId: $version->id,
                marks: round($marks, 2),
                source: 'manual',
                selectionRuleId: null,
            ));
        }

        return $selected;
    }
}

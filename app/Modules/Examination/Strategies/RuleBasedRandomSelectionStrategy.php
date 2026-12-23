<?php

namespace App\Modules\Examination\Strategies;

use App\Models\User;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Contracts\QuestionSelectionStrategyInterface;
use App\Modules\Examination\Domain\SelectedQuestionItem;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\QuestionBank\Models\Question;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Randomly draws an exact count of unique eligible questions matching taxonomy, difficulty, and type constraints.
 */
final class RuleBasedRandomSelectionStrategy implements QuestionSelectionStrategyInterface
{
    /**
     * @param  array<string, mixed>  $criteria
     * @param  array<int, int>  $excludeQuestionIds
     * @return Collection<int, SelectedQuestionItem>
     */
    public function select(User $owner, array $criteria, array $excludeQuestionIds = []): Collection
    {
        $requestedCount = (int) ($criteria['question_count'] ?? 0);

        if ($requestedCount <= 0) {
            throw new InsufficientQuestionPoolException('Random pool rule must request at least 1 question.');
        }

        $eligible = $this->eligibleQuery($owner, $criteria, $excludeQuestionIds)
            ->with('currentVersion')
            ->get();

        $availableCount = $eligible->count();

        if ($availableCount < $requestedCount) {
            throw new InsufficientQuestionPoolException(
                sprintf(
                    'Question pool shortfall: requested %d question(s), but only %d active eligible question(s) match the rule constraints.',
                    $requestedCount,
                    $availableCount
                ),
                $requestedCount,
                $availableCount,
            );
        }

        $marksOverride = isset($criteria['marks_per_question']) && $criteria['marks_per_question'] !== '' && $criteria['marks_per_question'] !== null
            ? round((float) $criteria['marks_per_question'], 2)
            : null;
        $ruleId = isset($criteria['rule_id']) ? (int) $criteria['rule_id'] : null;

        return $eligible
            ->shuffle()
            ->take($requestedCount)
            ->values()
            ->map(function (Question $question) use ($marksOverride, $ruleId): SelectedQuestionItem {
                $version = $question->currentVersion;
                $marks = $marksOverride ?? (float) $version->marks;

                if ($marks <= 0) {
                    throw new InsufficientQuestionPoolException("Selected question #{$question->id} has invalid marks.");
                }

                return new SelectedQuestionItem(
                    questionId: $question->id,
                    questionVersionId: $version->id,
                    marks: round($marks, 2),
                    source: 'rule',
                    selectionRuleId: $ruleId,
                );
            });
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @param  array<int, int>  $excludeQuestionIds
     */
    public function countEligible(User $owner, array $criteria, array $excludeQuestionIds = []): int
    {
        return $this->eligibleQuery($owner, $criteria, $excludeQuestionIds)->count();
    }

    /**
     * @param  array<string, mixed>  $criteria
     * @param  array<int, int>  $excludeQuestionIds
     * @return Builder<Question>
     */
    private function eligibleQuery(User $owner, array $criteria, array $excludeQuestionIds): Builder
    {
        $subjectId = ! empty($criteria['subject_id']) ? (int) $criteria['subject_id'] : null;
        $domainId = ! empty($criteria['domain_id']) ? (int) $criteria['domain_id'] : null;
        $topicId = ! empty($criteria['topic_id']) ? (int) $criteria['topic_id'] : null;
        $difficulty = filled($criteria['difficulty'] ?? null) ? (string) $criteria['difficulty'] : null;
        $questionType = filled($criteria['question_type'] ?? null) ? (string) $criteria['question_type'] : null;

        return Question::query()
            ->where('status', 'active')
            ->whereNotNull('current_version_id')
            ->when(! $owner->hasRole(UserRole::Admin), fn (Builder $q) => $q->where('created_by', $owner->id))
            ->when($excludeQuestionIds !== [], fn (Builder $q) => $q->whereNotIn('id', $excludeQuestionIds))
            ->when($topicId !== null, fn (Builder $q) => $q->where('topic_id', $topicId))
            ->when($domainId !== null && $topicId === null, fn (Builder $q) => $q->whereHas('topic', fn (Builder $t) => $t->where('domain_id', $domainId)))
            ->when($subjectId !== null && $domainId === null && $topicId === null, fn (Builder $q) => $q->whereHas('topic.domain', fn (Builder $d) => $d->where('subject_id', $subjectId)))
            ->when($difficulty !== null || $questionType !== null, function (Builder $q) use ($difficulty, $questionType): void {
                $q->whereHas('currentVersion', function (Builder $v) use ($difficulty, $questionType): void {
                    $v->when($difficulty !== null, fn (Builder $inner) => $inner->where('difficulty', $difficulty));
                    $v->when($questionType !== null, fn (Builder $inner) => $inner->where('type', $questionType));
                });
            });
    }
}

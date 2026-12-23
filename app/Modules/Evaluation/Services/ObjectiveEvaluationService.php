<?php

namespace App\Modules\Evaluation\Services;

use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Evaluation\Contracts\ObjectiveMarkingStrategyInterface;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Domain\ExamReleaseMode;
use DateTimeImmutable;

/**
 * Single authoritative server-side scoring engine for objective MCQs and finalized written totals (FR-15, FR-16, BR-06, BR-07).
 */
final class ObjectiveEvaluationService
{
    public function __construct(
        private readonly ObjectiveMarkingStrategyInterface $markingStrategy,
    ) {}

    /**
     * Evaluates objective items, aggregates any graded teacher_feedback marks, and persists a single ExamResult row.
     *
     * @return array{result: ExamResult, hasWritten: bool, pendingWritten: bool, previousTotal: ?float}
     */
    public function evaluateAndPersistResult(Attempt $attempt, DateTimeImmutable $nowUtc): array
    {
        $attempt->loadMissing(['exam', 'attemptQuestions.questionVersion', 'attemptQuestions.answer.feedback', 'result']);

        $exam = $attempt->exam;
        $negativeRatio = (float) $exam->negative_marking_ratio;
        $rawObjectiveSum = 0.0;
        $writtenSum = 0.0;
        $maxScore = 0.0;
        $hasWritten = false;
        $pendingWritten = false;

        foreach ($attempt->attemptQuestions as $aq) {
            /** @var AttemptQuestion $aq */
            $version = $aq->questionVersion;
            $qMax = (float) $aq->marks;
            $maxScore += $qMax;
            $answer = $aq->answer;

            if ($version->type->isWritten()) {
                $hasWritten = true;
                $feedback = $answer?->feedback;

                if ($feedback === null) {
                    $pendingWritten = true;
                } else {
                    $writtenMarks = round((float) $feedback->marks, 2);
                    $writtenSum += $writtenMarks;

                    if ($answer !== null && (float) $answer->awarded_marks !== $writtenMarks) {
                        $answer->update(['awarded_marks' => $writtenMarks]);
                    }
                }

                continue;
            }

            $selectedIds = $this->extractSelectedOptionIds($answer);
            $awarded = $this->markingStrategy->score($version, $selectedIds, $qMax, $negativeRatio);
            $rawObjectiveSum += $awarded;

            if ($answer !== null) {
                $answer->update(['awarded_marks' => $awarded]);
            }
        }

        // Documented policy (SRS §5.1): objective score floored at 0.00; percentage rounded half-up to 2 decimals.
        $objectiveScore = max(0.00, round($rawObjectiveSum, 2));
        $maxScore = round($maxScore, 2);
        $existingResult = $attempt->result;
        $previousTotal = $existingResult ? (float) $existingResult->total_score : null;

        if ($hasWritten && $pendingWritten) {
            $writtenScore = null;
            $totalScore = $objectiveScore;
            $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.00;
            $isPassed = null;
            $gradedAt = null;
            $releasedAt = null;
        } else {
            $writtenScore = $hasWritten ? round($writtenSum, 2) : 0.00;
            $totalScore = max(0.00, round($objectiveScore + $writtenScore, 2));
            $percentage = $maxScore > 0 ? round(($totalScore / $maxScore) * 100, 2) : 0.00;
            $isPassed = $percentage >= round((float) $exam->pass_threshold_percent, 2);
            $gradedAt = $existingResult?->graded_at?->format('Y-m-d H:i:s') ?? $nowUtc->format('Y-m-d H:i:s');

            if ($existingResult?->released_at !== null) {
                $releasedAt = $existingResult->released_at->format('Y-m-d H:i:s');
            } elseif (! $hasWritten && $exam->release_mode === ExamReleaseMode::ImmediateObjective) {
                $releasedAt = $nowUtc->format('Y-m-d H:i:s');
            } else {
                $releasedAt = null;
            }
        }

        $result = ExamResult::query()->updateOrCreate(
            ['attempt_id' => $attempt->id],
            [
                'objective_score' => $objectiveScore,
                'written_score' => $writtenScore,
                'total_score' => $totalScore,
                'max_score' => $maxScore,
                'percentage' => $percentage,
                'is_passed' => $isPassed,
                'released_at' => $releasedAt,
                'graded_at' => $gradedAt,
            ]
        );

        return [
            'result' => $result->fresh(),
            'hasWritten' => $hasWritten,
            'pendingWritten' => $pendingWritten,
            'previousTotal' => $previousTotal,
        ];
    }

    /**
     * @return array<int, int>
     */
    private function extractSelectedOptionIds(?Answer $answer): array
    {
        if ($answer === null) {
            return [];
        }

        if ($answer->selected_option_ids_json !== null && $answer->selected_option_ids_json !== []) {
            return array_values(array_unique(array_map('intval', (array) $answer->selected_option_ids_json)));
        }

        if ($answer->selected_option_id !== null) {
            return [(int) $answer->selected_option_id];
        }

        return [];
    }
}

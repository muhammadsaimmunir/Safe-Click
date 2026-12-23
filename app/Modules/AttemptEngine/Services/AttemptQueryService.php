<?php

namespace App\Modules\AttemptEngine\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptOptionOrder;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Builds key-stripped Exam Room payloads (BR-02), enforces synchronous deadline checks, and serves student history queries.
 */
final class AttemptQueryService
{
    public function __construct(
        private readonly AttemptSubmissionService $submissionService,
        private readonly ServerClockInterface $clock,
    ) {}

    public function reconcileIfExpired(Attempt $attempt, ?string $ip = null): Attempt
    {
        if ($attempt->isInProgress()) {
            $nowUtc = $this->clock->nowUtc();
            $effectiveEnd = $attempt->effective_end_at?->toDateTimeImmutable();

            if ($effectiveEnd !== null && $nowUtc >= $effectiveEnd) {
                return $this->submissionService->submit($attempt, 'timer_expired', $ip);
            }
        }

        return $attempt;
    }

    /**
     * Strictly omits is_correct, explanation, and rubric_text prior to submission/release (BR-02).
     *
     * @return array<string, mixed>
     */
    public function buildExamRoomPayload(Attempt $attempt): array
    {
        $attempt->load([
            'exam.subject',
            'attemptQuestions.questionVersion',
            'attemptQuestions.optionOrders.questionOption',
            'attemptQuestions.answer',
        ]);

        $nowUtc = $this->clock->nowUtc();
        $effectiveEnd = $attempt->effective_end_at?->toDateTimeImmutable();
        $remainingSeconds = $attempt->isInProgress() && $effectiveEnd !== null
            ? max(0, $effectiveEnd->getTimestamp() - $nowUtc->getTimestamp())
            : 0;

        $answeredCount = 0;
        $markedCount = 0;

        $questions = $attempt->attemptQuestions->map(function (AttemptQuestion $aq) use (&$answeredCount, &$markedCount): array {
            $version = $aq->questionVersion;
            $answer = $aq->answer;

            $isAnswered = $this->isAnswerPopulated($answer);
            if ($isAnswered) {
                $answeredCount++;
            }
            if ($aq->is_marked_for_review) {
                $markedCount++;
            }

            return [
                'attempt_question_id' => $aq->id,
                'order_no' => $aq->order_no,
                'type' => $version->type->value,
                'type_label' => $version->type->label(),
                'body' => $version->body,
                'marks' => (float) $aq->marks,
                'is_marked_for_review' => (bool) $aq->is_marked_for_review,
                'options' => $aq->optionOrders->map(fn (AttemptOptionOrder $oo): array => [
                    'id' => $oo->questionOption->id,
                    'option_text' => $oo->questionOption->option_text,
                    'display_order' => $oo->display_order,
                ])->values()->all(),
                'saved_answer' => [
                    'selected_option_id' => $answer?->selected_option_id,
                    'selected_option_ids' => $answer?->selected_option_ids_json ?? [],
                    'answer_text' => $answer?->answer_text,
                    'client_seq' => (int) ($answer?->client_seq ?? 0),
                    'saved_at_utc' => $answer?->saved_at?->toIso8601String(),
                    'is_answered' => $isAnswered,
                ],
            ];
        })->values()->all();

        return [
            'attempt_id' => $attempt->id,
            'exam_id' => $attempt->exam_id,
            'exam_title' => $attempt->exam->title,
            'attempt_number' => $attempt->attempt_number,
            'status' => $attempt->status->value,
            'secure_mode_enabled' => (bool) $attempt->exam->secure_mode_enabled,
            'restrict_copy_paste' => (bool) $attempt->exam->policySetting('restrict_copy_paste', true),
            'restrict_context_menu' => (bool) $attempt->exam->policySetting('restrict_context_menu', true),
            'interruption_countdown_seconds' => max(3, (int) $attempt->exam->policySetting('interruption_countdown_seconds', 10)),
            'timer_continues_during_interruption' => (bool) $attempt->exam->policySetting('timer_continues_during_interruption', true),
            'interruption_count' => (int) $attempt->interruption_count,
            'server_now_utc' => $nowUtc->format(DATE_ATOM),
            'started_at_utc' => $attempt->started_at?->toIso8601String(),
            'effective_end_at_utc' => $attempt->effective_end_at?->toIso8601String(),
            'remaining_seconds' => $remainingSeconds,
            'total_questions' => count($questions),
            'answered_count' => $answeredCount,
            'marked_count' => $markedCount,
            'questions' => $questions,
        ];
    }

    public function studentAttemptHistory(User $student, int $perPage = 15): LengthAwarePaginator
    {
        return Attempt::query()
            ->with(['exam.subject', 'result'])
            ->where('student_id', $student->id)
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function studentReleasedResults(User $student, int $perPage = 15): LengthAwarePaginator
    {
        return Attempt::query()
            ->with(['exam.subject', 'result'])
            ->where('student_id', $student->id)
            ->whereHas('result', fn ($r) => $r->whereNotNull('released_at'))
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function reconcileAllExpiredAttempts(): int
    {
        $nowSql = $this->clock->nowUtc()->format('Y-m-d H:i:s');

        $expired = Attempt::query()
            ->where('status', AttemptStatus::InProgress->value)
            ->where('effective_end_at', '<=', $nowSql)
            ->get();

        $count = 0;
        foreach ($expired as $attempt) {
            $this->submissionService->submit($attempt, 'cron_reconciled');
            $count++;
        }

        return $count;
    }

    private function isAnswerPopulated(?Answer $answer): bool
    {
        if ($answer === null) {
            return false;
        }

        if ($answer->selected_option_id !== null) {
            return true;
        }

        if ($answer->selected_option_ids_json !== null && $answer->selected_option_ids_json !== []) {
            return true;
        }

        return $answer->answer_text !== null && trim($answer->answer_text) !== '';
    }
}

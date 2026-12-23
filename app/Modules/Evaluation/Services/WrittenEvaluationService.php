<?php

namespace App\Modules\Evaluation\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Evaluation\Models\TeacherFeedback;
use App\Modules\Examination\Exceptions\InvalidExamStateException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Orchestrates teacher written-response grading queues, rubric review, mark bounds, and audited revisions (FR-16).
 */
final class WrittenEvaluationService
{
    public function __construct(
        private readonly AttemptQueryService $attemptQueries,
        private readonly ResultRecalculationService $recalculation,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, mixed>
     */
    public function gradingWorkspaceData(User $actor, array $filters = []): array
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $isAdmin = $actor->hasRole(UserRole::Admin);
        $examId = filled($filters['exam_id'] ?? null) ? (int) $filters['exam_id'] : null;
        $statusFilter = in_array($filters['status'] ?? 'pending', ['pending', 'graded', 'all'], true)
            ? (string) ($filters['status'] ?? 'pending')
            : 'pending';
        $search = trim((string) ($filters['search'] ?? ''));

        $writtenTypes = [QuestionType::ShortAnswer->value, QuestionType::LongAnswer->value];

        $exams = Exam::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->get(['id', 'title', 'status']);

        $allItemsQuery = AttemptQuestion::query()
            ->with([
                'attempt.student:id,name,email',
                'attempt.exam:id,title,created_by,release_mode',
                'questionVersion',
                'answer.feedback.teacher:id,name',
            ])
            ->whereHas('questionVersion', fn (Builder $q) => $q->whereIn('type', $writtenTypes))
            ->whereHas('attempt', function (Builder $q) use ($isAdmin, $actor, $examId): void {
                $q->where('status', '!=', AttemptStatus::InProgress->value)
                    ->when($examId !== null, fn (Builder $a) => $a->where('exam_id', $examId))
                    ->whereHas('exam', fn (Builder $e) => $e->when(! $isAdmin, fn (Builder $inner) => $inner->where('created_by', $actor->id)));
            })
            ->when($search !== '', function (Builder $q) use ($search): void {
                $term = "%{$search}%";
                $q->whereHas('attempt.student', fn (Builder $s) => $s->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->orderBy('attempt_id')
            ->orderBy('order_no');

        /** @var Collection<int, AttemptQuestion> $allItems */
        $allItems = $allItemsQuery->get();

        $totalCount = $allItems->count();
        $gradedCount = $allItems->filter(fn (AttemptQuestion $aq) => $aq->answer?->feedback !== null)->count();
        $pendingCount = $totalCount - $gradedCount;

        $queueItems = $allItems->filter(function (AttemptQuestion $aq) use ($statusFilter): bool {
            $isGraded = $aq->answer?->feedback !== null;

            return match ($statusFilter) {
                'pending' => ! $isGraded,
                'graded' => $isGraded,
                default => true,
            };
        })->values();

        $selectedId = filled($filters['item'] ?? null) ? (int) $filters['item'] : null;
        $selectedItem = $selectedId !== null
            ? ($allItems->firstWhere('id', $selectedId) ?? $queueItems->first() ?? $allItems->first())
            : ($queueItems->first() ?? $allItems->first());

        $nextPendingItem = $allItems->first(
            fn (AttemptQuestion $aq) => $aq->answer?->feedback === null && $aq->id !== $selectedItem?->id
        );

        $progressState = match (true) {
            $totalCount === 0 => 'No Written Responses',
            $pendingCount === 0 => 'Fully Graded',
            $gradedCount === 0 => 'Pending Grading',
            default => 'Partially Graded',
        };

        return [
            'exams' => $exams,
            'queueItems' => $queueItems,
            'selectedItem' => $selectedItem,
            'nextPendingId' => $nextPendingItem?->id,
            'summary' => [
                'total' => $totalCount,
                'graded' => $gradedCount,
                'pending' => $pendingCount,
                'state' => $progressState,
                'percent' => $totalCount > 0 ? (int) round(($gradedCount / $totalCount) * 100) : 0,
            ],
            'filters' => [
                'exam_id' => $examId,
                'status' => $statusFilter,
                'search' => $search,
            ],
        ];
    }

    public function gradeAttemptQuestion(
        User $actor,
        AttemptQuestion $attemptQuestion,
        float $marks,
        ?string $feedbackText,
        ?string $ip = null,
    ): TeacherFeedback {
        $attemptQuestion->load(['attempt.exam', 'questionVersion', 'answer.feedback']);
        $attempt = $attemptQuestion->attempt;
        $exam = $attempt->exam;

        if (! $actor->hasRole(UserRole::Admin) && $exam->created_by !== $actor->id) {
            throw new AuthorizationException('You are not authorized to evaluate responses for this examination.');
        }

        if (! $attemptQuestion->questionVersion->type->isWritten()) {
            throw ValidationException::withMessages([
                'marks' => 'Only short-answer or long-answer written questions can be graded manually.',
            ]);
        }

        if (! $attempt->status->isFinalized()) {
            throw new InvalidExamStateException('Cannot grade responses while the student attempt is still in progress.');
        }

        $maxMarks = (float) $attemptQuestion->marks;
        $normalizedMarks = round($marks, 2);

        if ($normalizedMarks < 0 || $normalizedMarks > $maxMarks) {
            throw ValidationException::withMessages([
                'marks' => sprintf('Awarded marks must be between 0.00 and %.2f.', $maxMarks),
            ]);
        }

        return DB::transaction(function () use ($actor, $attempt, $attemptQuestion, $normalizedMarks, $feedbackText, $ip): TeacherFeedback {
            /** @var Attempt $lockedAttempt */
            $lockedAttempt = Attempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();
            $nowUtc = $this->clock->nowUtc()->format('Y-m-d H:i:s');

            /** @var Answer $answer */
            $answer = Answer::query()->firstOrCreate(
                [
                    'attempt_id' => $lockedAttempt->id,
                    'attempt_question_id' => $attemptQuestion->id,
                ],
                [
                    'selected_option_id' => null,
                    'selected_option_ids_json' => null,
                    'answer_text' => null,
                    'client_seq' => 0,
                    'saved_at' => $nowUtc,
                ]
            );

            $existingFeedback = TeacherFeedback::query()->where('answer_id', $answer->id)->first();
            $previousMarks = $existingFeedback ? (float) $existingFeedback->marks : null;
            $cleanFeedback = $feedbackText !== null && trim($feedbackText) !== '' ? trim($feedbackText) : null;

            $feedback = TeacherFeedback::query()->updateOrCreate(
                ['answer_id' => $answer->id],
                [
                    'teacher_id' => $actor->id,
                    'marks' => $normalizedMarks,
                    'feedback_text' => $cleanFeedback,
                    'updated_at' => $nowUtc,
                ]
            );

            $answer->update(['awarded_marks' => $normalizedMarks]);

            $this->recalculation->recalculateAttempt(
                $lockedAttempt,
                $actor,
                reason: $previousMarks !== null ? 'written_grade_revised' : 'written_graded',
                ip: $ip,
            );

            $this->auditLogger->log(
                $actor->id,
                $previousMarks !== null ? 'written_grade_revised' : 'written_answer_graded',
                'attempt_question',
                $attemptQuestion->id,
                [
                    'attempt_id' => $lockedAttempt->id,
                    'exam_id' => $lockedAttempt->exam_id,
                    'previous_marks' => $previousMarks,
                    'new_marks' => $normalizedMarks,
                ],
                $ip,
            );

            return $feedback->fresh(['teacher', 'answer']);
        });
    }
}

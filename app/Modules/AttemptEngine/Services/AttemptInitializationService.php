<?php

namespace App\Modules\AttemptEngine\Services;

use App\Models\User;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Exceptions\AttemptEligibilityException;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptOptionOrder;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Services\ExamEligibilityService;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Shared\Contracts\ServerClockInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Authorizes, initializes, and resumes student examination attempts with frozen question/option order (FR-09, BR-01, BR-03, BR-04).
 */
final class AttemptInitializationService
{
    public function __construct(
        private readonly ExamEligibilityService $eligibilityService,
        private readonly AttemptSubmissionService $submissionService,
        private readonly AuditLoggerInterface $auditLogger,
        private readonly ServerClockInterface $clock,
    ) {}

    /**
     * Lists published examinations assigned to the student with live server availability and attempt counts.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function listAssignedForStudent(User $student, string $filter = 'all'): Collection
    {
        $nowUtc = $this->clock->nowUtc();
        $nowSql = $nowUtc->format('Y-m-d H:i:s');

        $exams = Exam::query()
            ->with(['creator:id,name', 'subject:id,name'])
            ->withCount('examQuestions')
            ->where('status', ExamStatus::Published->value)
            ->where(function ($query) use ($student): void {
                $query->whereHas('assignments', fn ($a) => $a->where('student_id', $student->id))
                    ->orWhereIn('id', function ($sub) use ($student): void {
                        $sub->select('ea.exam_id')
                            ->from('exam_assignments as ea')
                            ->join('class_students as cs', 'cs.class_id', '=', 'ea.class_id')
                            ->where('cs.student_id', $student->id);
                    })
                    ->orWhereIn('id', function ($sub) use ($student): void {
                        $sub->select('ea.exam_id')
                            ->from('exam_assignments as ea')
                            ->join('group_memberships as gm', 'gm.group_id', '=', 'ea.group_id')
                            ->where('gm.student_id', $student->id);
                    });
            })
            ->orderBy('start_at')
            ->get();

        // Reconcile any expired in_progress attempts before computing counts so student dashboard is never stale.
        $expiredInProgress = Attempt::query()
            ->where('student_id', $student->id)
            ->where('status', AttemptStatus::InProgress->value)
            ->where('effective_end_at', '<=', $nowSql)
            ->get();

        foreach ($expiredInProgress as $expired) {
            $this->submissionService->submit($expired, 'timer_expired');
        }

        $attemptsByExam = Attempt::query()
            ->where('student_id', $student->id)
            ->orderByDesc('attempt_number')
            ->get()
            ->groupBy('exam_id');

        $items = $exams->map(function (Exam $exam) use ($student, $attemptsByExam): array {
            /** @var Collection<int, Attempt> $examAttempts */
            $examAttempts = $attemptsByExam->get($exam->id, collect());
            $activeAttempt = $examAttempts->first(fn (Attempt $a) => $a->isInProgress());
            $completedCount = $examAttempts->filter(fn (Attempt $a) => $a->status->isFinalized())->count();

            $eligibility = $this->eligibilityService->evaluateAccess(
                $exam,
                $student,
                $completedCount,
                $activeAttempt !== null,
            );

            return [
                'exam' => $exam,
                'eligibility' => $eligibility,
                'attemptsUsed' => $completedCount,
                'activeAttempt' => $activeAttempt,
                'latestAttempt' => $examAttempts->first(),
            ];
        });

        if ($filter === 'upcoming') {
            return $items->filter(fn (array $row) => $row['eligibility']->windowState === 'upcoming')->values();
        }

        if ($filter === 'open') {
            return $items->filter(fn (array $row) => $row['eligibility']->windowState === 'open')->values();
        }

        return $items->values();
    }

    public function startOrResume(User $student, Exam $exam, ?string $ip = null): Attempt
    {
        return DB::transaction(function () use ($student, $exam, $ip): Attempt {
            /** @var Exam $lockedExam */
            $lockedExam = Exam::query()->whereKey($exam->id)->lockForUpdate()->firstOrFail();

            $nowUtc = $this->clock->nowUtc();

            $existingAttempts = Attempt::query()
                ->where('exam_id', $lockedExam->id)
                ->where('student_id', $student->id)
                ->orderByDesc('attempt_number')
                ->lockForUpdate()
                ->get();

            /** @var Attempt|null $active */
            $active = $existingAttempts->first(fn (Attempt $a) => $a->isInProgress());

            if ($active !== null) {
                $activeEnd = $active->effective_end_at?->toDateTimeImmutable();

                if ($activeEnd !== null && $nowUtc >= $activeEnd) {
                    $this->submissionService->submit($active, 'timer_expired', $ip);
                    $existingAttempts = Attempt::query()
                        ->where('exam_id', $lockedExam->id)
                        ->where('student_id', $student->id)
                        ->orderByDesc('attempt_number')
                        ->get();
                } else {
                    return $active;
                }
            }

            $completedCount = $existingAttempts->filter(fn (Attempt $a) => $a->status->isFinalized())->count();
            $eligibility = $this->eligibilityService->evaluateAccess(
                $lockedExam,
                $student,
                $completedCount,
                hasInProgressAttempt: false,
            );

            if (! $eligibility->eligible) {
                throw new AttemptEligibilityException($eligibility->reason);
            }

            $examQuestions = $lockedExam->examQuestions()
                ->with(['questionVersion.options'])
                ->orderBy('order_no')
                ->get();

            if ($examQuestions->isEmpty()) {
                throw new AttemptEligibilityException('This examination contains no active questions.');
            }

            $nextAttemptNumber = ((int) ($existingAttempts->max('attempt_number') ?? 0)) + 1;
            $durationSeconds = max(1, (int) $lockedExam->duration_seconds);
            $candidateEnd = $nowUtc->modify("+{$durationSeconds} seconds");
            $examWindowEnd = $lockedExam->end_at->toDateTimeImmutable();
            $effectiveEnd = $candidateEnd < $examWindowEnd ? $candidateEnd : $examWindowEnd;

            $attempt = Attempt::create([
                'exam_id' => $lockedExam->id,
                'student_id' => $student->id,
                'attempt_number' => $nextAttemptNumber,
                'started_at' => $nowUtc->format('Y-m-d H:i:s'),
                'effective_end_at' => $effectiveEnd->format('Y-m-d H:i:s'),
                'status' => AttemptStatus::InProgress->value,
                'active_lock_flag' => 1,
            ]);

            $orderedQuestions = $lockedExam->shuffle_questions
                ? $examQuestions->shuffle()->values()
                : $examQuestions->values();

            foreach ($orderedQuestions as $qIdx => $eq) {
                $attemptQuestion = AttemptQuestion::create([
                    'attempt_id' => $attempt->id,
                    'question_version_id' => $eq->question_version_id,
                    'marks' => $eq->marks,
                    'order_no' => $qIdx + 1,
                    'is_marked_for_review' => false,
                ]);

                $version = $eq->questionVersion;
                if ($version->type->isObjective() && $version->options->isNotEmpty()) {
                    $options = $lockedExam->shuffle_options
                        ? $version->options->shuffle()->values()
                        : $version->options->values();

                    foreach ($options as $optIdx => $option) {
                        AttemptOptionOrder::create([
                            'attempt_question_id' => $attemptQuestion->id,
                            'question_option_id' => $option->id,
                            'display_order' => $optIdx + 1,
                        ]);
                    }
                }
            }

            $this->auditLogger->log(
                $student->id,
                'attempt_started',
                'attempt',
                $attempt->id,
                [
                    'exam_id' => $lockedExam->id,
                    'attempt_number' => $nextAttemptNumber,
                    'effective_end_at_utc' => $effectiveEnd->format('Y-m-d H:i:s'),
                ],
                $ip,
            );

            return $attempt;
        });
    }
}

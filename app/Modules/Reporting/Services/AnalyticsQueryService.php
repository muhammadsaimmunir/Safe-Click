<?php

namespace App\Modules\Reporting\Services;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Computes database-driven analytics and Chart.js datasets with explicit denominators (FR-19).
 */
final class AnalyticsQueryService
{
    public function __construct(
        private readonly AttemptQueryService $attemptQueries,
        private readonly ExamAssignmentService $assignments,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function teacherExamAnalytics(User $actor, ?Exam $scopedExam = null, array $filters = []): array
    {
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $isAdmin = $actor->hasRole(UserRole::Admin);

        $exams = Exam::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->get(['id', 'title', 'status', 'total_marks', 'pass_threshold_percent']);

        $classes = AcademicClass::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('teacher_id', $actor->id))
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedExam = $scopedExam
            ?? (filled($filters['exam_id'] ?? null) ? $exams->firstWhere('id', (int) $filters['exam_id']) : null)
            ?? $exams->first();

        $classId = filled($filters['class_id'] ?? null) ? (int) $filters['class_id'] : null;

        if ($selectedExam === null) {
            return [
                'exams' => $exams,
                'classes' => $classes,
                'selectedExam' => null,
                'selectedClassId' => null,
                'metrics' => null,
                'distribution' => ['labels' => [], 'counts' => []],
                'questionStats' => collect(),
            ];
        }

        $eligibleStudents = $this->assignments->resolveEligibleStudents($selectedExam);

        if ($classId !== null) {
            $classStudentIds = DB::table('class_students')
                ->where('class_id', $classId)
                ->pluck('student_id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $eligibleStudents = $eligibleStudents->filter(fn (User $u) => in_array($u->id, $classStudentIds, true))->values();
        } else {
            $classStudentIds = null;
        }

        $attemptsQuery = Attempt::query()
            ->with(['result'])
            ->where('exam_id', $selectedExam->id)
            ->when($classStudentIds !== null, fn (Builder $q) => $q->whereIn('student_id', $classStudentIds === [] ? [-1] : $classStudentIds));

        $attempts = $attemptsQuery->get();
        $finalized = $attempts->filter(fn (Attempt $a) => $a->status->isFinalized());
        $graded = $finalized->filter(fn (Attempt $a) => $a->result !== null && $a->result->graded_at !== null);
        $pendingGrading = $finalized->filter(fn (Attempt $a) => $a->status === AttemptStatus::PendingReview);

        $assignedCount = $eligibleStudents->count();
        $participatingStudents = $attempts->pluck('student_id')->unique()->count();
        $submittedStudents = $finalized->pluck('student_id')->unique()->count();

        $gradedCount = $graded->count();
        $passedCount = $graded->filter(fn (Attempt $a) => $a->result->is_passed === true)->count();

        $scores = $graded->map(fn (Attempt $a) => (float) $a->result->total_score);
        $percents = $graded->map(fn (Attempt $a) => (float) $a->result->percentage);

        $buckets = [
            '0–19%' => 0,
            '20–39%' => 0,
            '40–59%' => 0,
            '60–79%' => 0,
            '80–100%' => 0,
        ];

        foreach ($percents as $pct) {
            if ($pct < 20) {
                $buckets['0–19%']++;
            } elseif ($pct < 40) {
                $buckets['20–39%']++;
            } elseif ($pct < 60) {
                $buckets['40–59%']++;
            } elseif ($pct < 80) {
                $buckets['60–79%']++;
            } else {
                $buckets['80–100%']++;
            }
        }

        $finalizedIds = $finalized->pluck('id')->all();
        $examQuestions = $selectedExam->examQuestions()
            ->with('questionVersion')
            ->orderBy('order_no')
            ->get();

        $aqRows = $finalizedIds === []
            ? collect()
            : AttemptQuestion::query()
                ->with('answer')
                ->whereIn('attempt_id', $finalizedIds)
                ->get()
                ->groupBy('question_version_id');

        $questionStats = $examQuestions->map(function (ExamQuestion $eq) use ($aqRows): array {
            $instances = $aqRows->get($eq->question_version_id, collect());
            $totalInstances = $instances->count();
            $answeredInstances = $instances->filter(fn (AttemptQuestion $aq) => $aq->answer !== null)->count();
            $awardedSum = $instances->sum(fn (AttemptQuestion $aq) => (float) ($aq->answer?->awarded_marks ?? 0.0));
            $maxMarks = (float) $eq->marks;
            $avgAwarded = $totalInstances > 0 ? round($awardedSum / $totalInstances, 2) : 0.0;
            $avgAccuracyPercent = ($totalInstances > 0 && $maxMarks > 0)
                ? max(0.0, min(100.0, round(($avgAwarded / $maxMarks) * 100, 1)))
                : 0.0;

            return [
                'order_no' => $eq->order_no,
                'question_version_id' => $eq->question_version_id,
                'body' => $eq->questionVersion?->body ?? '',
                'type_label' => $eq->questionVersion?->type?->label() ?? '',
                'difficulty' => $eq->questionVersion?->difficulty?->label() ?? '',
                'max_marks' => $maxMarks,
                'total_attempts' => $totalInstances,
                'answered_count' => $answeredInstances,
                'unanswered_count' => $totalInstances - $answeredInstances,
                'avg_awarded_marks' => $avgAwarded,
                'accuracy_percent' => $avgAccuracyPercent,
            ];
        });

        return [
            'exams' => $exams,
            'classes' => $classes,
            'selectedExam' => $selectedExam,
            'selectedClassId' => $classId,
            'metrics' => [
                'assigned_students' => $assignedCount,
                'participating_students' => $participatingStudents,
                'submitted_students' => $submittedStudents,
                'participation_rate' => $assignedCount > 0 ? round(($participatingStudents / $assignedCount) * 100, 1) : null,
                'submission_rate' => $assignedCount > 0 ? round(($submittedStudents / $assignedCount) * 100, 1) : null,
                'total_attempts' => $attempts->count(),
                'finalized_attempts' => $finalized->count(),
                'graded_attempts' => $gradedCount,
                'pending_grading_attempts' => $pendingGrading->count(),
                'released_attempts' => $finalized->filter(fn (Attempt $a) => $a->result?->released_at !== null)->count(),
                'average_score' => $gradedCount > 0 ? round((float) $scores->avg(), 2) : null,
                'average_percent' => $gradedCount > 0 ? round((float) $percents->avg(), 1) : null,
                'highest_score' => $gradedCount > 0 ? round((float) $scores->max(), 2) : null,
                'lowest_score' => $gradedCount > 0 ? round((float) $scores->min(), 2) : null,
                'passed_count' => $passedCount,
                'pass_rate' => $gradedCount > 0 ? round(($passedCount / $gradedCount) * 100, 1) : null,
                'total_interruptions' => (int) $attempts->sum('interruption_count'),
                'flagged_attempts' => $attempts->where('flagged_for_review', true)->count(),
            ],
            'distribution' => [
                'labels' => array_keys($buckets),
                'counts' => array_values($buckets),
            ],
            'questionStats' => $questionStats,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function studentPerformanceAnalytics(User $student): array
    {
        $allAttempts = Attempt::query()
            ->with(['exam.subject', 'result'])
            ->where('student_id', $student->id)
            ->orderBy('submitted_at')
            ->orderBy('id')
            ->get();

        $releasedAttempts = $allAttempts
            ->filter(fn (Attempt $a) => $a->result?->released_at !== null)
            ->values();

        $releasedCount = $releasedAttempts->count();
        $passedCount = $releasedAttempts->filter(fn (Attempt $a) => $a->result->is_passed === true)->count();

        return [
            'released_count' => $releasedCount,
            'passed_count' => $passedCount,
            'total_attempts' => $allAttempts->count(),
            'pending_attempts' => $allAttempts->filter(fn (Attempt $a) => $a->status === AttemptStatus::PendingReview)->count(),
            'average_percent' => $releasedCount > 0 ? round((float) $releasedAttempts->avg(fn (Attempt $a) => (float) $a->result->percentage), 1) : null,
            'highest_percent' => $releasedCount > 0 ? round((float) $releasedAttempts->max(fn (Attempt $a) => (float) $a->result->percentage), 1) : null,
            'trend_labels' => $releasedAttempts->map(fn (Attempt $a) => ($a->exam?->title ?? 'Exam').' (#'.$a->attempt_number.')')->all(),
            'trend_percentages' => $releasedAttempts->map(fn (Attempt $a) => round((float) $a->result->percentage, 1))->all(),
            'trend_thresholds' => $releasedAttempts->map(fn (Attempt $a) => round((float) ($a->exam?->pass_threshold_percent ?? 50), 1))->all(),
        ];
    }
}

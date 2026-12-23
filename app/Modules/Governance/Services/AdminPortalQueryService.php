<?php

namespace App\Modules\Governance\Services;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Subject;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Models\AuditLog;
use App\Modules\Shared\Contracts\ServerClockInterface;
use App\Modules\Transfer\Contracts\ReportExporterInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Provides real database-driven Admin overview metrics, academic reporting, audit log queries, and formula-safe CSV exports.
 */
final class AdminPortalQueryService
{
    public function __construct(
        private readonly ServerClockInterface $clock,
        private readonly ReportExporterInterface $exporter,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function overviewMetrics(): array
    {
        $roleCounts = User::query()
            ->select('role', DB::raw('COUNT(*) as total'))
            ->groupBy('role')
            ->pluck('total', 'role');

        $sinceUtc = $this->clock->nowUtc()->modify('-13 days')->format('Y-m-d 00:00:00');
        $dailyAudit = AuditLog::query()
            ->where('created_at', '>=', $sinceUtc)
            ->select(DB::raw('DATE(created_at) as day'), DB::raw('COUNT(*) as total'))
            ->groupBy('day')
            ->orderBy('day')
            ->pluck('total', 'day');

        $examStatusCounts = Exam::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $finalizedAttempts = Attempt::query()
            ->where('status', '!=', AttemptStatus::InProgress->value)
            ->count();
        $pendingReviewAttempts = Attempt::query()
            ->where('status', AttemptStatus::PendingReview->value)
            ->count();
        $releasedResultsCount = ExamResult::query()->whereNotNull('released_at')->count();
        $gradedCount = ExamResult::query()->whereNotNull('graded_at')->count();
        $avgInstitutionPercent = $gradedCount > 0
            ? round((float) ExamResult::query()->whereNotNull('graded_at')->avg('percentage'), 1)
            : null;

        return [
            'totalUsers' => User::query()->count(),
            'activeUsers' => User::query()->where('status', AccountStatus::Active->value)->count(),
            'adminCount' => (int) ($roleCounts[UserRole::Admin->value] ?? 0),
            'teacherCount' => (int) ($roleCounts[UserRole::Teacher->value] ?? 0),
            'studentCount' => (int) ($roleCounts[UserRole::Student->value] ?? 0),
            'activeSubjects' => Subject::query()->where('status', 'active')->count(),
            'activeClasses' => AcademicClass::query()->where('status', 'active')->count(),
            'activeExams' => (int) ($examStatusCounts['published'] ?? 0),
            'totalExams' => Exam::query()->count(),
            'examStatusCounts' => [
                'draft' => (int) ($examStatusCounts['draft'] ?? 0),
                'published' => (int) ($examStatusCounts['published'] ?? 0),
                'closed' => (int) ($examStatusCounts['closed'] ?? 0),
                'archived' => (int) ($examStatusCounts['archived'] ?? 0),
            ],
            'finalizedAttempts' => $finalizedAttempts,
            'pendingReviewAttempts' => $pendingReviewAttempts,
            'releasedResultsCount' => $releasedResultsCount,
            'gradedResultsCount' => $gradedCount,
            'avgInstitutionPercent' => $avgInstitutionPercent,
            'recentAuditLogs' => AuditLog::query()->with('actor')->orderByDesc('id')->limit(8)->get(),
            'dailyAuditLabels' => $dailyAudit->keys()->values()->all(),
            'dailyAuditCounts' => $dailyAudit->values()->map(fn ($v) => (int) $v)->all(),
        ];
    }

    /**
     * Computes live subject-level academic reporting summaries with explicit denominators.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function academicSubjectSummaries(): Collection
    {
        $subjects = Subject::query()
            ->withCount(['domains', 'topics'])
            ->orderBy('name')
            ->get();

        return $subjects->map(function (Subject $subject): array {
            $questionsCount = DB::table('questions as q')
                ->join('topics as t', 't.id', '=', 'q.topic_id')
                ->join('domains as d', 'd.id', '=', 't.domain_id')
                ->where('d.subject_id', $subject->id)
                ->where('q.status', 'active')
                ->count();

            $examsCount = Exam::query()->where('subject_id', $subject->id)->count();

            $gradedQuery = DB::table('results as r')
                ->join('attempts as a', 'a.id', '=', 'r.attempt_id')
                ->join('exams as e', 'e.id', '=', 'a.exam_id')
                ->where('e.subject_id', $subject->id)
                ->whereNotNull('r.graded_at');

            $gradedAttemptsCount = (clone $gradedQuery)->count();
            $avgPercent = $gradedAttemptsCount > 0
                ? round((float) (clone $gradedQuery)->avg('r.percentage'), 1)
                : null;

            return [
                'subject' => $subject,
                'questions_count' => $questionsCount,
                'exams_count' => $examsCount,
                'graded_attempts_count' => $gradedAttemptsCount,
                'avg_percent' => $avgPercent,
            ];
        });
    }

    public function sanitizeCsvCell(mixed $value): string
    {
        return $this->exporter::sanitizeCell($value);
    }

    /**
     * @param  iterable<int, array<int, mixed>>  $rows
     * @param  array<int, string>  $headers
     */
    public function streamFormulaSafeCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        return $this->exporter->stream($filename, $headers, $rows);
    }
}

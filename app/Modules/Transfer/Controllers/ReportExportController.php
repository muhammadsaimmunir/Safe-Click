<?php

namespace App\Modules\Transfer\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Transfer\Contracts\ReportExporterInterface;
use App\Modules\Transfer\Exporters\XlsxReportExporter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authorized formula-safe CSV and optional XLSX report export controller (FR-18, BR-09).
 */
final class ReportExportController extends Controller
{
    public function __construct(
        private readonly ReportExporterInterface $csvExporter,
        private readonly XlsxReportExporter $xlsxExporter,
        private readonly AttemptQueryService $attemptQueries,
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);
        $actor = $request->user();
        $isAdmin = $actor->hasRole(UserRole::Admin);

        $exams = Exam::query()
            ->when(! $isAdmin, fn (Builder $q) => $q->where('created_by', $actor->id))
            ->orderByDesc('id')
            ->get(['id', 'title', 'status']);

        $classes = AcademicClass::query()
            ->withCount('students')
            ->when(! $isAdmin, fn (Builder $q) => $q->where('teacher_id', $actor->id))
            ->orderBy('name')
            ->get();

        return view('teacher.exports.index', [
            'exams' => $exams,
            'classes' => $classes,
            'xlsxSupported' => XlsxReportExporter::isSupported(),
        ]);
    }

    public function exportExamResultsCsv(Request $request, Exam $exam): StreamedResponse
    {
        Gate::authorize('view', $exam);
        $this->attemptQueries->reconcileAllExpiredAttempts();

        $query = $this->buildExamResultsQuery($exam, $request);
        $count = (clone $query)->count();

        $this->auditLogger->log(
            $request->user()->id,
            'export_generated',
            'exam_results_csv',
            $exam->id,
            [
                'rows' => $count,
                'status_filter' => $request->query('status', 'all'),
                'class_id' => $request->query('class_id'),
            ],
            $request->ip(),
        );

        $rows = $this->yieldExamResultRows($query);

        return $this->csvExporter->stream(
            'exam-'.$exam->id.'-results.csv',
            $this->examResultHeaders(),
            $rows,
        );
    }

    public function exportExamResultsXlsx(Request $request, Exam $exam): StreamedResponse|Response
    {
        Gate::authorize('view', $exam);

        if (! XlsxReportExporter::isSupported()) {
            return response('XLSX export is unavailable because PhpSpreadsheet is not installed on this server. Please use CSV export.', 501);
        }

        $this->attemptQueries->reconcileAllExpiredAttempts();
        $query = $this->buildExamResultsQuery($exam, $request);
        $count = (clone $query)->count();

        $this->auditLogger->log(
            $request->user()->id,
            'export_generated',
            'exam_results_xlsx',
            $exam->id,
            ['rows' => $count],
            $request->ip(),
        );

        return $this->xlsxExporter->stream(
            'exam-'.$exam->id.'-results.xlsx',
            $this->examResultHeaders(),
            $this->yieldExamResultRows($query),
        );
    }

    public function exportClassProgressCsv(Request $request, AcademicClass $academicClass): StreamedResponse
    {
        $actor = $request->user();
        if (! $actor->hasRole(UserRole::Admin) && (int) $academicClass->teacher_id !== $actor->id) {
            abort(403, 'You are only authorized to export progress for classes you teach.');
        }

        $this->attemptQueries->reconcileAllExpiredAttempts();

        $students = $academicClass->students()->orderBy('name')->get();
        $teacherExamIds = Exam::query()
            ->when(! $actor->hasRole(UserRole::Admin), fn (Builder $q) => $q->where('created_by', $actor->id))
            ->pluck('id')
            ->all();

        $this->auditLogger->log(
            $actor->id,
            'export_generated',
            'class_progress_csv',
            $academicClass->id,
            ['students' => $students->count()],
            $request->ip(),
        );

        $rows = $students->map(function (User $student) use ($teacherExamIds): array {
            $attempts = $teacherExamIds === []
                ? collect()
                : Attempt::query()
                    ->with('result')
                    ->where('student_id', $student->id)
                    ->whereIn('exam_id', $teacherExamIds)
                    ->where('status', '!=', AttemptStatus::InProgress->value)
                    ->get();

            $graded = $attempts->filter(fn (Attempt $a) => $a->result?->graded_at !== null);
            $avgPercent = $graded->isNotEmpty()
                ? number_format((float) $graded->avg(fn (Attempt $a) => (float) $a->result->percentage), 1).'%'
                : 'N/A';

            return [
                $student->id,
                $student->name,
                $student->email,
                $attempts->count(),
                $graded->count(),
                $graded->filter(fn (Attempt $a) => $a->result->is_passed === true)->count(),
                $avgPercent,
                $attempts->max('submitted_at') ?? '',
            ];
        });

        return $this->csvExporter->stream(
            'class-'.$academicClass->id.'-progress.csv',
            ['Student ID', 'Student Name', 'Email', 'Submitted Attempts', 'Graded Attempts', 'Passed Attempts', 'Average Graded %', 'Last Submitted UTC'],
            $rows,
        );
    }

    public function exportAttemptsCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Exam::class);
        $actor = $request->user();
        $isAdmin = $actor->hasRole(UserRole::Admin);

        $examId = $request->filled('exam_id') ? (int) $request->query('exam_id') : null;
        if ($examId !== null) {
            $exam = Exam::query()->findOrFail($examId);
            Gate::authorize('view', $exam);
        }

        $this->attemptQueries->reconcileAllExpiredAttempts();

        $query = Attempt::query()
            ->with(['student:id,name,email', 'exam:id,title,created_by', 'result'])
            ->whereHas('exam', fn (Builder $q) => $q->when(! $isAdmin, fn (Builder $e) => $e->where('created_by', $actor->id)))
            ->when($examId !== null, fn (Builder $q) => $q->where('exam_id', $examId))
            ->when(filled($request->query('status')), fn (Builder $q) => $q->where('status', $request->query('status')))
            ->orderByDesc('id');

        $count = (clone $query)->count();
        $this->auditLogger->log(
            $actor->id,
            'export_generated',
            'attempt_summaries_csv',
            $examId,
            ['rows' => $count],
            $request->ip(),
        );

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $a) {
                yield [
                    $a->id,
                    $a->exam?->title ?? '',
                    $a->student?->name ?? '',
                    $a->student?->email ?? '',
                    $a->attempt_number,
                    $a->status->label(),
                    $a->interruption_count,
                    $a->flagged_for_review ? 'Review Suggested' : 'Normal',
                    $a->result?->graded_at ? number_format((float) $a->result->total_score, 2) : 'Pending',
                    $a->started_at?->toIso8601String() ?? '',
                    $a->submitted_at?->toIso8601String() ?? '',
                ];
            }
        })();

        return $this->csvExporter->stream(
            'safeclick-attempt-summaries.csv',
            ['Attempt ID', 'Examination', 'Student Name', 'Student Email', 'Attempt #', 'Status', 'Interruptions', 'Review Cue', 'Total Score', 'Started UTC', 'Submitted UTC'],
            $rows,
        );
    }

    /**
     * @return Builder<Attempt>
     */
    private function buildExamResultsQuery(Exam $exam, Request $request): Builder
    {
        $classId = $request->filled('class_id') ? (int) $request->query('class_id') : null;
        $classStudentIds = $classId !== null
            ? DB::table('class_students')->where('class_id', $classId)->pluck('student_id')->map(fn ($id) => (int) $id)->all()
            : null;

        $statusFilter = (string) $request->query('status', 'all');

        return Attempt::query()
            ->with(['student:id,name,email', 'result'])
            ->where('exam_id', $exam->id)
            ->where('status', '!=', AttemptStatus::InProgress->value)
            ->when($classStudentIds !== null, fn (Builder $q) => $q->whereIn('student_id', $classStudentIds === [] ? [-1] : $classStudentIds))
            ->when($statusFilter === 'released_only', fn (Builder $q) => $q->whereHas('result', fn (Builder $r) => $r->whereNotNull('released_at')))
            ->when($statusFilter === 'graded_only', fn (Builder $q) => $q->whereHas('result', fn (Builder $r) => $r->whereNotNull('graded_at')))
            ->orderBy('student_id')
            ->orderBy('attempt_number');
    }

    /**
     * @return list<string>
     */
    private function examResultHeaders(): array
    {
        return [
            'Student Name',
            'Student Email',
            'Attempt #',
            'Status',
            'Objective Score',
            'Written Score',
            'Total Score',
            'Max Score',
            'Percentage',
            'Pass / Fail',
            'Interruptions',
            'Submitted UTC',
            'Released UTC',
        ];
    }

    /**
     * @param  Builder<Attempt>  $query
     * @return iterable<int, array<int, mixed>>
     */
    private function yieldExamResultRows(Builder $query): iterable
    {
        foreach ($query->cursor() as $attempt) {
            $res = $attempt->result;

            yield [
                $attempt->student?->name ?? '',
                $attempt->student?->email ?? '',
                $attempt->attempt_number,
                $attempt->status->label(),
                $res ? number_format((float) $res->objective_score, 2) : '0.00',
                $res?->written_score !== null ? number_format((float) $res->written_score, 2) : 'Pending',
                $res ? number_format((float) $res->total_score, 2) : '0.00',
                $res ? number_format((float) $res->max_score, 2) : '0.00',
                $res?->is_passed !== null ? number_format((float) $res->percentage, 2).'%' : 'Pending',
                $res?->is_passed === null ? 'Pending' : ($res->is_passed ? 'Passed' : 'Not Passed'),
                $attempt->interruption_count,
                $attempt->submitted_at?->toIso8601String() ?? '',
                $res?->released_at?->toIso8601String() ?? 'Unreleased',
            ];
        }
    }
}

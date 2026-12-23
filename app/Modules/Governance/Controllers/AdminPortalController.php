<?php

namespace App\Modules\Governance\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\Auth\Domain\AccountStatus;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Models\Exam;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\Governance\Contracts\SystemSettingsInterface;
use App\Modules\Governance\Models\AuditLog;
use App\Modules\Governance\Requests\UpdateSystemSettingsRequest;
use App\Modules\Governance\Services\AdminPortalQueryService;
use App\Modules\Governance\Services\LogRetentionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Thin Admin controller for Overview, Roles, Examinations summary, Reports, Audit Logs, and System Settings.
 */
final class AdminPortalController extends Controller
{
    public function __construct(
        private readonly AdminPortalQueryService $queries,
        private readonly SystemSettingsInterface $settings,
        private readonly AuditLoggerInterface $auditLogger,
    ) {}

    public function dashboard(): View
    {
        return view('admin.overview', $this->queries->overviewMetrics());
    }

    public function roles(): View
    {
        $counts = [
            'admin' => User::query()->where('role', UserRole::Admin->value)->where('status', AccountStatus::Active->value)->count(),
            'teacher' => User::query()->where('role', UserRole::Teacher->value)->where('status', AccountStatus::Active->value)->count(),
            'student' => User::query()->where('role', UserRole::Student->value)->where('status', AccountStatus::Active->value)->count(),
        ];

        return view('admin.roles', ['counts' => $counts]);
    }

    public function examinations(Request $request): View
    {
        $exams = Exam::query()
            ->with(['creator', 'subject'])
            ->when(filled($request->query('search')), fn ($q) => $q->where('title', 'like', '%'.trim((string) $request->query('search')).'%'))
            ->when(filled($request->query('status')), fn ($q) => $q->where('status', $request->query('status')))
            ->when(filled($request->query('subject_id')), fn ($q) => $q->where('subject_id', $request->query('subject_id')))
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.exams', [
            'exams' => $exams,
            'subjects' => Subject::query()->orderBy('name')->get(),
            'filters' => $request->only(['search', 'status', 'subject_id']),
        ]);
    }

    public function reports(): View
    {
        $metrics = $this->queries->overviewMetrics();
        $subjectSummaries = $this->queries->academicSubjectSummaries();

        return view('admin.reports', [
            'metrics' => $metrics,
            'subjectSummaries' => $subjectSummaries,
        ]);
    }

    public function exportUsersCsv(Request $request): StreamedResponse
    {
        $count = User::query()->count();
        $this->auditLogger->log($request->user()->id, 'export_generated', 'admin_users_report', null, ['rows' => $count], $request->ip());

        $rows = (function () {
            foreach (User::query()->orderBy('id')->cursor() as $u) {
                yield [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->role->label(),
                    $u->status->value,
                    $u->last_login_at?->toIso8601String() ?? 'Never',
                    $u->created_at?->toIso8601String(),
                ];
            }
        })();

        return $this->queries->streamFormulaSafeCsv(
            'safeclick-users-summary.csv',
            ['ID', 'Name', 'Email', 'Role', 'Status', 'Last Login UTC', 'Created At UTC'],
            $rows,
        );
    }

    public function exportExamsCsv(Request $request): StreamedResponse
    {
        $exams = Exam::query()
            ->with(['creator:id,name', 'subject:id,name'])
            ->withCount(['examQuestions'])
            ->orderByDesc('id')
            ->get();

        $this->auditLogger->log($request->user()->id, 'export_generated', 'admin_exams_report', null, ['rows' => $exams->count()], $request->ip());

        $rows = $exams->map(function (Exam $exam): array {
            $gradedResults = ExamResult::query()
                ->whereHas('attempt', fn ($a) => $a->where('exam_id', $exam->id))
                ->whereNotNull('graded_at')
                ->get();

            $gradedCount = $gradedResults->count();
            $avgPercent = $gradedCount > 0 ? number_format((float) $gradedResults->avg('percentage'), 1).'%' : 'N/A';
            $passedCount = $gradedResults->where('is_passed', true)->count();
            $passRate = $gradedCount > 0 ? number_format(($passedCount / $gradedCount) * 100, 1).'%' : 'N/A';

            return [
                $exam->id,
                $exam->title,
                $exam->creator?->name ?? 'Unknown',
                $exam->subject?->name ?? 'General',
                $exam->status->label(),
                $exam->exam_questions_count,
                number_format((float) $exam->total_marks, 2),
                $gradedCount,
                $avgPercent,
                $passRate,
                $exam->start_at?->toIso8601String() ?? '',
                $exam->end_at?->toIso8601String() ?? '',
            ];
        });

        return $this->queries->streamFormulaSafeCsv(
            'safeclick-examinations-report.csv',
            ['Exam ID', 'Title', 'Instructor', 'Subject', 'Status', 'Questions', 'Total Marks', 'Graded Attempts', 'Average Score', 'Pass Rate', 'Start UTC', 'End UTC'],
            $rows,
        );
    }

    public function auditLogs(Request $request): View
    {
        $logs = AuditLog::query()
            ->with('actor')
            ->when(filled($request->query('action')), fn ($q) => $q->where('action', $request->query('action')))
            ->when(filled($request->query('actor_id')), fn ($q) => $q->where('actor_id', $request->query('actor_id')))
            ->when(filled($request->query('search')), function ($q) use ($request): void {
                $term = '%'.trim((string) $request->query('search')).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('action', 'like', $term)
                        ->orWhere('entity_type', 'like', $term)
                        ->orWhere('ip_address', 'like', $term);
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $actors = User::query()->orderBy('name')->get(['id', 'name', 'role']);
        $actions = AuditLog::query()->select('action')->distinct()->orderBy('action')->pluck('action');

        return view('admin.audit-logs', [
            'logs' => $logs,
            'actors' => $actors,
            'actions' => $actions,
            'filters' => $request->only(['search', 'action', 'actor_id']),
        ]);
    }

    public function exportAuditCsv(Request $request): StreamedResponse
    {
        $query = AuditLog::query()
            ->with('actor')
            ->when(filled($request->query('action')), fn ($q) => $q->where('action', $request->query('action')))
            ->when(filled($request->query('actor_id')), fn ($q) => $q->where('actor_id', $request->query('actor_id')))
            ->when(filled($request->query('search')), function ($q) use ($request): void {
                $term = '%'.trim((string) $request->query('search')).'%';
                $q->where(function ($sub) use ($term): void {
                    $sub->where('action', 'like', $term)
                        ->orWhere('entity_type', 'like', $term)
                        ->orWhere('ip_address', 'like', $term);
                });
            })
            ->orderByDesc('id');

        $count = (clone $query)->count();
        $this->auditLogger->log($request->user()->id, 'export_generated', 'audit_logs', null, ['rows' => $count], $request->ip());

        $rows = (function () use ($query) {
            foreach ($query->cursor() as $log) {
                yield [
                    $log->id,
                    $log->created_at?->toIso8601String(),
                    $log->actor?->name ?? 'System',
                    $log->action,
                    $log->entity_type,
                    $log->entity_id ?? '',
                    $log->ip_address ?? '',
                ];
            }
        })();

        return $this->queries->streamFormulaSafeCsv(
            'safeclick-audit-logs.csv',
            ['ID', 'Timestamp UTC', 'Actor', 'Action', 'Entity Type', 'Entity ID', 'IP Address'],
            $rows,
        );
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'values' => [
                'institution_name' => $this->settings->get('institution_name', 'SafeClick Academic Institution'),
                'display_timezone' => $this->settings->get('display_timezone', 'UTC'),
                'academic_term' => $this->settings->get('academic_term', 'Fall 2025'),
                'default_pass_threshold_percent' => $this->settings->get('default_pass_threshold_percent', 50),
                'default_attempt_limit' => $this->settings->get('default_attempt_limit', 1),
                'default_negative_marking_enabled' => $this->settings->get('default_negative_marking_enabled', false),
                'default_release_mode' => $this->settings->get('default_release_mode', 'manual'),
                'secure_mode_default' => $this->settings->get('secure_mode_default', true),
                'interruption_countdown_seconds' => $this->settings->get('interruption_countdown_seconds', 10),
                'interruption_flag_threshold' => $this->settings->get('interruption_flag_threshold', 3),
                'activity_log_retention_days' => $this->settings->get('activity_log_retention_days', 365),
                'audit_log_retention_days' => $this->settings->get('audit_log_retention_days', 730),
            ],
            'timezones' => \DateTimeZone::listIdentifiers(),
        ]);
    }

    public function updateSettings(UpdateSystemSettingsRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $actorId = $request->user()->id;

        $this->settings->set('institution_name', $data['institution_name'], 'string', $actorId);
        $this->settings->set('display_timezone', $data['display_timezone'], 'string', $actorId);
        $this->settings->set('academic_term', $data['academic_term'], 'string', $actorId);
        $this->settings->set('default_pass_threshold_percent', (int) $data['default_pass_threshold_percent'], 'int', $actorId);
        $this->settings->set('default_attempt_limit', (int) $data['default_attempt_limit'], 'int', $actorId);
        $this->settings->set('default_negative_marking_enabled', $request->boolean('default_negative_marking_enabled'), 'bool', $actorId);
        $this->settings->set('default_release_mode', $data['default_release_mode'], 'string', $actorId);
        $this->settings->set('secure_mode_default', $request->boolean('secure_mode_default'), 'bool', $actorId);
        $this->settings->set('interruption_flag_threshold', (int) $data['interruption_flag_threshold'], 'int', $actorId);
        $this->settings->set('activity_log_retention_days', (int) $data['activity_log_retention_days'], 'int', $actorId);
        $this->settings->set('audit_log_retention_days', (int) $data['audit_log_retention_days'], 'int', $actorId);

        $this->auditLogger->log($actorId, 'system_settings_updated', 'system_settings', null, ['term' => $data['academic_term']], $request->ip());

        return back()->with('status', 'System settings updated and audit entry recorded.');
    }

    public function pruneLogs(Request $request, LogRetentionService $retention): RedirectResponse
    {
        $summary = $retention->pruneExpired($request->user()->id, $request->ip());

        return back()->with('status', sprintf(
            'Retention cleanup completed: removed %d activity log(s) and %d audit log(s) older than configured thresholds.',
            $summary['activity_pruned'],
            $summary['audit_pruned'],
        ));
    }
}

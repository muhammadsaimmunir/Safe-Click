<?php

namespace App\Modules\Reporting\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Examination\Models\Exam;
use App\Modules\Reporting\Services\AnalyticsQueryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Teacher database-driven performance analytics controller (FR-19).
 */
final class AnalyticsController extends Controller
{
    public function __construct(
        private readonly AnalyticsQueryService $analytics,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Exam::class);

        return view('teacher.analytics.index', $this->analytics->teacherExamAnalytics(
            $request->user(),
            null,
            $request->only(['exam_id', 'class_id']),
        ));
    }

    public function forExam(Request $request, Exam $exam): View
    {
        Gate::authorize('view', $exam);

        return view('teacher.analytics.index', $this->analytics->teacherExamAnalytics(
            $request->user(),
            $exam,
            $request->only(['class_id']),
        ));
    }
}

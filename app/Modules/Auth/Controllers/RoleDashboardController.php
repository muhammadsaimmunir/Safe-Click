<?php

namespace App\Modules\Auth\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AttemptEngine\Services\AttemptInitializationService;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\Examination\Models\Exam;
use App\Modules\Reporting\Services\AnalyticsQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Routes authenticated users to role-specific dashboards and renders Phase 5 Teacher/Student entry portals.
 */
final class RoleDashboardController extends Controller
{
    public function redirectToRoleDashboard(Request $request): RedirectResponse
    {
        return redirect($request->user()->role->dashboardPath());
    }

    public function teacherDashboard(Request $request): View
    {
        $teacher = $request->user();
        $assignedClasses = $teacher->taughtClasses()->withCount('students')->get();
        $examsQuery = Exam::query()->where('created_by', $teacher->id);
        $examsCount = (clone $examsQuery)->count();
        $publishedExamsCount = (clone $examsQuery)->where('status', 'published')->count();
        $recentExams = (clone $examsQuery)
            ->with(['subject'])
            ->withCount(['examQuestions', 'assignments'])
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'assignedClasses' => $assignedClasses,
            'examsCount' => $examsCount,
            'publishedExamsCount' => $publishedExamsCount,
            'recentExams' => $recentExams,
        ]);
    }

    public function studentDashboard(
        Request $request,
        AttemptInitializationService $initializer,
        AttemptQueryService $attemptQueries,
        AnalyticsQueryService $analytics,
    ): View {
        $student = $request->user();
        $enrolledClasses = $student->enrolledClasses()->with('teacher')->get();
        $groups = $student->studentGroups()->get();
        $assignedExams = $initializer->listAssignedForStudent($student);
        $releasedResults = $attemptQueries->studentReleasedResults($student, 5);

        return view('student.dashboard', [
            'student' => $student,
            'enrolledClasses' => $enrolledClasses,
            'groups' => $groups,
            'assignedExams' => $assignedExams,
            'releasedResults' => $releasedResults,
            'performance' => $analytics->studentPerformanceAnalytics($student),
        ]);
    }
}

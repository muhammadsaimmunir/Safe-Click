<?php

use App\Http\Controllers\FoundationController;
use App\Modules\Academic\Controllers\AdminAcademicController;
use App\Modules\AttemptEngine\Controllers\ExamAttemptController;
use App\Modules\AttemptEngine\Controllers\StudentExamController;
use App\Modules\Auth\Controllers\AdminUserController;
use App\Modules\Auth\Controllers\LoginController;
use App\Modules\Auth\Controllers\PasswordResetController;
use App\Modules\Auth\Controllers\ProfileController;
use App\Modules\Auth\Controllers\RoleDashboardController;
use App\Modules\Evaluation\Controllers\WrittenEvaluationController;
use App\Modules\Examination\Controllers\ExamController;
use App\Modules\Governance\Controllers\AdminPortalController;
use App\Modules\Monitoring\Controllers\AttemptMonitoringController;
use App\Modules\QuestionBank\Controllers\QuestionController;
use App\Modules\Reporting\Controllers\AnalyticsController;
use App\Modules\Reporting\Controllers\ResultManagementController;
use App\Modules\Transfer\Controllers\QuestionImportController;
use App\Modules\Transfer\Controllers\ReportExportController;
use Illuminate\Support\Facades\Route;

// Public & Health Routes
Route::get('/', [FoundationController::class, 'landing'])->name('home');
Route::get('/help/technical-requirements', [FoundationController::class, 'technicalRequirements'])->name('help.technical');
Route::get('/privacy', [FoundationController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [FoundationController::class, 'terms'])->name('legal.terms');
Route::get('/health', [FoundationController::class, 'health'])->name('health');

if (app()->environment('local', 'testing')) {
    Route::get('/ui-kit', [FoundationController::class, 'uiKit'])->name('ui-kit');
}

// Guest Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'authenticate'])->name('login.attempt');

    Route::get('/forgot-password', [PasswordResetController::class, 'requestForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendLink'])->name('password.email');

    Route::get('/reset-password/{token}', [PasswordResetController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

// Authenticated Shared Routes
Route::middleware(['auth', 'active.account'])->group(function (): void {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [RoleDashboardController::class, 'redirectToRoleDashboard'])->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::put('/profile', [ProfileController::class, 'updateProfile'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
});

// Administrator Portal Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', 'active.account', 'role:admin'])->group(function (): void {
    Route::get('/dashboard', [AdminPortalController::class, 'dashboard'])->name('dashboard');
    Route::get('/roles', [AdminPortalController::class, 'roles'])->name('roles.index');
    Route::get('/exams', [AdminPortalController::class, 'examinations'])->name('exams.index');
    Route::get('/reports', [AdminPortalController::class, 'reports'])->name('reports.index');
    Route::get('/reports/export.csv', [AdminPortalController::class, 'exportUsersCsv'])->name('reports.export');
    Route::get('/reports/exams/export.csv', [AdminPortalController::class, 'exportExamsCsv'])->name('reports.exams.export');
    Route::get('/audit-logs', [AdminPortalController::class, 'auditLogs'])->name('audit.index');
    Route::get('/audit-logs/export.csv', [AdminPortalController::class, 'exportAuditCsv'])->name('audit.export');
    Route::get('/settings', [AdminPortalController::class, 'settings'])->name('settings.index');
    Route::put('/settings', [AdminPortalController::class, 'updateSettings'])->name('settings.update');
    Route::post('/settings/prune-logs', [AdminPortalController::class, 'pruneLogs'])->name('settings.prune-logs');

    // Users Management
    Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
    Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
    Route::put('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
    Route::patch('/users/{user}/toggle-status', [AdminUserController::class, 'toggleStatus'])->name('users.toggle-status');

    // Academic Structure
    Route::get('/subjects', [AdminAcademicController::class, 'subjects'])->name('subjects.index');
    Route::post('/subjects', [AdminAcademicController::class, 'storeSubject'])->name('subjects.store');
    Route::put('/subjects/{subject}', [AdminAcademicController::class, 'updateSubject'])->name('subjects.update');
    Route::patch('/subjects/{subject}/toggle', [AdminAcademicController::class, 'toggleSubject'])->name('subjects.toggle');

    Route::get('/academic', [AdminAcademicController::class, 'domainsAndTopics'])->name('academic.index');
    Route::post('/domains', [AdminAcademicController::class, 'storeDomain'])->name('domains.store');
    Route::post('/topics', [AdminAcademicController::class, 'storeTopic'])->name('topics.store');
    Route::patch('/topics/{topic}/toggle', [AdminAcademicController::class, 'toggleTopic'])->name('topics.toggle');

    Route::get('/classes', [AdminAcademicController::class, 'classesAndGroups'])->name('classes.index');
    Route::post('/classes', [AdminAcademicController::class, 'storeClass'])->name('classes.store');
    Route::put('/classes/{academicClass}/teacher', [AdminAcademicController::class, 'assignTeacher'])->name('classes.teacher');
    Route::post('/classes/{academicClass}/enroll', [AdminAcademicController::class, 'enrollStudents'])->name('classes.enroll');
    Route::delete('/classes/{academicClass}/students/{student}', [AdminAcademicController::class, 'removeStudent'])->name('classes.remove-student');

    Route::post('/groups', [AdminAcademicController::class, 'storeGroup'])->name('groups.store');
    Route::post('/groups/{group}/members', [AdminAcademicController::class, 'addGroupMembers'])->name('groups.add-members');
    Route::delete('/groups/{group}/members/{student}', [AdminAcademicController::class, 'removeGroupMember'])->name('groups.remove-member');
});

// Teacher Portal Routes (Phase 6: Question Bank & Bulk Import; Phase 7+: Exams & Grading)
Route::prefix('teacher')->name('teacher.')->middleware(['auth', 'active.account', 'role:teacher,admin'])->group(function (): void {
    Route::get('/dashboard', [RoleDashboardController::class, 'teacherDashboard'])->name('dashboard');

    Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
    Route::get('/questions/create', [QuestionController::class, 'create'])->name('questions.create');
    Route::post('/questions', [QuestionController::class, 'store'])->name('questions.store');
    Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
    Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
    Route::patch('/questions/{question}/archive', [QuestionController::class, 'toggleArchive'])->name('questions.archive');

    Route::get('/questions/import', [QuestionImportController::class, 'index'])->name('questions.import');
    Route::get('/questions/template.csv', [QuestionImportController::class, 'template'])->name('questions.template');
    Route::post('/questions/import', [QuestionImportController::class, 'preview'])->name('questions.import.preview');
    Route::post('/questions/import/commit', [QuestionImportController::class, 'commit'])->name('questions.import.commit');

    Route::get('/exams', [ExamController::class, 'index'])->name('exams.index');
    Route::get('/exams/create', [ExamController::class, 'create'])->name('exams.create');
    Route::post('/exams', [ExamController::class, 'store'])->name('exams.store');
    Route::post('/exams/pool-check', [ExamController::class, 'checkPoolAvailability'])->name('exams.pool-check');
    Route::get('/exams/{exam}/edit', [ExamController::class, 'edit'])->name('exams.edit');
    Route::put('/exams/{exam}', [ExamController::class, 'update'])->name('exams.update');
    Route::post('/exams/{exam}/regenerate-pool', [ExamController::class, 'regeneratePool'])->name('exams.regenerate-pool');
    Route::get('/exams/{exam}/preview', [ExamController::class, 'preview'])->name('exams.preview');
    Route::get('/exams/{exam}/assign', [ExamController::class, 'assignForm'])->name('exams.assign');
    Route::post('/exams/{exam}/assign', [ExamController::class, 'assign'])->name('exams.assign.store');
    Route::delete('/exams/{exam}/assignments/{assignment}', [ExamController::class, 'removeAssignment'])->name('exams.assignments.destroy');
    Route::post('/exams/{exam}/publish', [ExamController::class, 'publish'])->name('exams.publish');
    Route::post('/exams/{exam}/close', [ExamController::class, 'close'])->name('exams.close');
    Route::patch('/exams/{exam}/archive', [ExamController::class, 'archive'])->name('exams.archive');

    // Live Attempt Monitoring & Activity Observations (Phase 9)
    Route::get('/attempts', [AttemptMonitoringController::class, 'index'])->name('attempts.index');
    Route::get('/attempts/poll', [AttemptMonitoringController::class, 'poll'])->name('attempts.poll');
    Route::get('/attempts/export.csv', [ReportExportController::class, 'exportAttemptsCsv'])->name('attempts.export.csv');
    Route::get('/exams/{exam}/attempts', [AttemptMonitoringController::class, 'forExam'])->name('exams.attempts');
    Route::get('/attempts/{attempt}', [AttemptMonitoringController::class, 'show'])->name('attempts.show');
    Route::post('/attempts/{attempt}/review-note', [AttemptMonitoringController::class, 'saveReviewNote'])->name('attempts.review-note');

    // Written Evaluation & Result Management (Phase 10)
    Route::get('/evaluation', [WrittenEvaluationController::class, 'index'])->name('evaluation.index');
    Route::post('/written/{attemptQuestion}/grade', [WrittenEvaluationController::class, 'gradeWritten'])->name('evaluation.grade');
    Route::post('/answers/{answer}/grade', [WrittenEvaluationController::class, 'gradeByAnswer'])->name('answers.grade');

    Route::get('/results', [ResultManagementController::class, 'index'])->name('results.index');
    Route::get('/exams/{exam}/results', [ResultManagementController::class, 'forExam'])->name('exams.results');
    Route::get('/exams/{exam}/results/preview', [ResultManagementController::class, 'preview'])->name('exams.results.preview');
    Route::post('/exams/{exam}/recalculate', [ResultManagementController::class, 'recalculate'])->name('exams.recalculate');
    Route::post('/exams/{exam}/release', [ResultManagementController::class, 'releaseExam'])->name('exams.release');
    Route::post('/attempts/{attempt}/release', [ResultManagementController::class, 'releaseAttempt'])->name('attempts.release');

    // Analytics & Formula-Safe Exports (Phase 11)
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/exams/{exam}/analytics', [AnalyticsController::class, 'forExam'])->name('exams.analytics');
    Route::get('/exports', [ReportExportController::class, 'index'])->name('exports.index');
    Route::get('/exams/{exam}/results/export.csv', [ReportExportController::class, 'exportExamResultsCsv'])->name('exams.results.export.csv');
    Route::get('/exams/{exam}/results/export.xlsx', [ReportExportController::class, 'exportExamResultsXlsx'])->name('exams.results.export.xlsx');
    Route::get('/classes/{academicClass}/progress/export.csv', [ReportExportController::class, 'exportClassProgressCsv'])->name('classes.progress.export.csv');
});

// Student Portal & Examination Engine Routes
Route::middleware(['auth', 'active.account', 'role:student'])->group(function (): void {
    Route::prefix('student')->name('student.')->group(function (): void {
        Route::get('/dashboard', [RoleDashboardController::class, 'studentDashboard'])->name('dashboard');
        Route::get('/exams', [StudentExamController::class, 'exams'])->name('exams.index');
        Route::get('/exams/{exam}/instructions', [StudentExamController::class, 'instructions'])->name('exams.instructions');
        Route::post('/exams/{exam}/start', [StudentExamController::class, 'start'])->name('exams.start');
        Route::get('/attempts', [StudentExamController::class, 'history'])->name('attempts.index');
        Route::get('/results', [StudentExamController::class, 'results'])->name('results.index');
        Route::get('/results/{attempt}', [StudentExamController::class, 'showResult'])->name('results.show');
    });

    Route::prefix('attempts')->name('attempts.')->group(function (): void {
        Route::get('/{attempt}', [ExamAttemptController::class, 'show'])->name('show');
        Route::get('/{attempt}/questions', [ExamAttemptController::class, 'questions'])->name('questions');
        Route::post('/{attempt}/answers', [ExamAttemptController::class, 'saveAnswer'])->name('answers.save');
        Route::post('/{attempt}/questions/{attemptQuestion}/review', [ExamAttemptController::class, 'toggleReview'])->name('questions.review');
        Route::post('/{attempt}/events', [AttemptMonitoringController::class, 'storeEvent'])
            ->middleware('throttle:attempt-events')
            ->name('events.store');
        Route::post('/{attempt}/submit', [ExamAttemptController::class, 'submit'])->name('submit');
        Route::get('/{attempt}/confirmation', [ExamAttemptController::class, 'confirmation'])->name('confirmation');
    });
});

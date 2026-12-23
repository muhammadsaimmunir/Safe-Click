<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptOptionOrder;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Services\AttemptSubmissionService;
use App\Modules\Evaluation\Services\WrittenEvaluationService;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Reporting\Services\AnalyticsQueryService;
use App\Modules\Reporting\Services\ResultReleaseService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class AnalyticsExportsAndAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_deterministic_analytics_authorized_exports_formula_safety_and_retention_endpoints(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();

        // Include spreadsheet formula injection string in student1's name!
        $student1 = User::factory()->student()->create(['name' => '=cmd|\' /C calc\'!A0']);
        $student2 = User::factory()->student()->create(['name' => 'Maya Lin']);
        $student3 = User::factory()->student()->create(['name' => 'No Show Student']);

        $topic = Topic::factory()->create();
        $classA = AcademicClass::factory()->create(['teacher_id' => $teacher->id, 'name' => 'Class Alpha']);
        $classA->students()->attach([$student1->id, $student2->id]);

        $otherClass = AcademicClass::factory()->create(['teacher_id' => $otherTeacher->id, 'name' => 'Other Class']);

        $bank = app(QuestionBankService::class);
        $q1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Q1 Deterministic MCQ?',
            'marks' => 4,
            'options' => ['Right', 'Wrong'],
            'correct_option' => 0,
        ]);

        $q2 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Q2 Deterministic Written?',
            'marks' => 6,
            'rubric_text' => 'Clear explanation.',
        ]);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Analytics Baseline Exam',
            'pass_threshold_percent' => 50.00,
            'total_marks' => 10.00,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'release_mode' => ExamReleaseMode::Manual,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q1->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q2->current_version_id, 'marks' => 6.00, 'order_no' => 2]);

        // Assign to classA (student1, student2) + student3 directly (total 3 assigned)
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$classA->id], [], [$student3->id], true);

        $rightOpt = $q1->currentVersion->options->firstWhere('option_text', 'Right')->id;
        $wrongOpt = $q1->currentVersion->options->firstWhere('option_text', 'Wrong')->id;

        // Student 1: 4 + 6 = 10/10 (100%, Passed, 2 interruptions)
        $a1 = Attempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student1->id,
            'attempt_number' => 1,
            'started_at' => now('UTC')->subMinutes(30),
            'effective_end_at' => now('UTC')->addMinutes(30),
            'status' => AttemptStatus::InProgress->value,
            'active_lock_flag' => 1,
            'interruption_count' => 2,
        ]);
        $a1q1 = AttemptQuestion::create(['attempt_id' => $a1->id, 'question_version_id' => $q1->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        $a1q2 = AttemptQuestion::create(['attempt_id' => $a1->id, 'question_version_id' => $q2->current_version_id, 'marks' => 6.00, 'order_no' => 2]);
        AttemptOptionOrder::create(['attempt_question_id' => $a1q1->id, 'question_option_id' => $rightOpt, 'display_order' => 1]);
        Answer::create(['attempt_id' => $a1->id, 'attempt_question_id' => $a1q1->id, 'selected_option_id' => $rightOpt, 'client_seq' => 1, 'saved_at' => now('UTC')]);
        Answer::create(['attempt_id' => $a1->id, 'attempt_question_id' => $a1q2->id, 'answer_text' => 'Full answer.', 'client_seq' => 1, 'saved_at' => now('UTC')]);
        app(AttemptSubmissionService::class)->submit($a1, 'manual');
        app(WrittenEvaluationService::class)->gradeAttemptQuestion($teacher, $a1q2, 6.0, 'Excellent');

        // Student 2: 4 + 0 = 4/10 (40%, Not Passed, 0 interruptions)
        $a2 = Attempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student2->id,
            'attempt_number' => 1,
            'started_at' => now('UTC')->subMinutes(20),
            'effective_end_at' => now('UTC')->addMinutes(40),
            'status' => AttemptStatus::InProgress->value,
            'active_lock_flag' => 1,
        ]);
        $a2q1 = AttemptQuestion::create(['attempt_id' => $a2->id, 'question_version_id' => $q1->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        $a2q2 = AttemptQuestion::create(['attempt_id' => $a2->id, 'question_version_id' => $q2->current_version_id, 'marks' => 6.00, 'order_no' => 2]);
        AttemptOptionOrder::create(['attempt_question_id' => $a2q1->id, 'question_option_id' => $rightOpt, 'display_order' => 1]);
        Answer::create(['attempt_id' => $a2->id, 'attempt_question_id' => $a2q1->id, 'selected_option_id' => $rightOpt, 'client_seq' => 1, 'saved_at' => now('UTC')]);
        Answer::create(['attempt_id' => $a2->id, 'attempt_question_id' => $a2q2->id, 'answer_text' => 'Weak.', 'client_seq' => 1, 'saved_at' => now('UTC')]);
        app(AttemptSubmissionService::class)->submit($a2, 'manual');
        app(WrittenEvaluationService::class)->gradeAttemptQuestion($teacher, $a2q2, 0.0, 'Needs detail');

        app(ResultReleaseService::class)->releaseExamResults($teacher, $exam);

        // 1. Verify exact deterministic teacher analytics service numbers
        $stats = app(AnalyticsQueryService::class)->teacherExamAnalytics($teacher, $exam);
        $this->assertSame(3, $stats['metrics']['assigned_students']);
        $this->assertSame(2, $stats['metrics']['submitted_students']);
        $this->assertSame(66.7, $stats['metrics']['submission_rate']);
        $this->assertSame(7.0, $stats['metrics']['average_score']);
        $this->assertSame(70.0, $stats['metrics']['average_percent']);
        $this->assertSame(10.0, $stats['metrics']['highest_score']);
        $this->assertSame(4.0, $stats['metrics']['lowest_score']);
        $this->assertSame(50.0, $stats['metrics']['pass_rate']);
        $this->assertSame(2, $stats['metrics']['total_interruptions']);
        $this->assertSame([0, 0, 1, 0, 1], $stats['distribution']['counts']);
        // Question-level: Q1 4/4 on both -> 100.0%, Q2 (6+0)/2=3 of 6 -> 50.0%
        $this->assertSame(100.0, $stats['questionStats'][0]['accuracy_percent']);
        $this->assertSame(50.0, $stats['questionStats'][1]['accuracy_percent']);

        // 2. Render Teacher, Admin, and Student Analytics Views cleanly
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/analytics")
            ->assertStatus(200)
            ->assertSee('70.0%')
            ->assertSee('50.0%');

        $this->actingAs($admin)->get('/admin/reports')
            ->assertStatus(200)
            ->assertSee('1 Published')
            ->assertSee('70.0%')
            ->assertDontSee('No academic subjects');

        $this->actingAs($student1)->get('/student/results')
            ->assertStatus(200)
            ->assertSee('100.0%')
            ->assertSee('Personal Score Trend');

        // 3. Authorization enforcement across ALL export endpoints (BR-09)
        $this->actingAs($student1)->get('/teacher/exports')->assertStatus(403);
        $this->actingAs($student1)->get("/teacher/exams/{$exam->id}/results/export.csv")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/exams/{$exam->id}/results/export.csv")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/exams/{$exam->id}/results/export.xlsx")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/classes/{$classA->id}/progress/export.csv")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/attempts/export.csv?exam_id={$exam->id}")->assertStatus(403);
        $this->actingAs($teacher)->get("/teacher/classes/{$otherClass->id}/progress/export.csv")->assertStatus(403);
        $this->actingAs($teacher)->get('/admin/reports/exams/export.csv')->assertStatus(403);
        $this->actingAs($teacher)->post('/admin/settings/prune-logs')->assertStatus(403);

        // 4. Formula-safe streaming CSV exports & audit records
        $csvResp = $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/results/export.csv?status=released_only");
        $csvResp->assertStatus(200);
        $csv = $csvResp->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=cmd|", $csv);
        $this->assertStringContainsString('Maya Lin', $csv);
        $this->assertDatabaseHas('audit_logs', ['action' => 'export_generated', 'entity_type' => 'exam_results_csv', 'entity_id' => $exam->id]);

        // Optional XLSX cleanly reports 501 when PhpSpreadsheet absent
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/results/export.xlsx")->assertStatus(501);

        // Class progress & Attempt summaries CSV
        $classCsv = $this->actingAs($teacher)->get("/teacher/classes/{$classA->id}/progress/export.csv");
        $classCsv->assertStatus(200);
        $this->assertStringContainsString('Maya Lin', $classCsv->streamedContent());

        $attemptCsv = $this->actingAs($teacher)->get("/teacher/attempts/export.csv?exam_id={$exam->id}");
        $attemptCsv->assertStatus(200);
        $this->assertStringContainsString('Analytics Baseline Exam', $attemptCsv->streamedContent());

        // Admin exams report CSV & retention endpoint + CLI command
        $adminExamsCsv = $this->actingAs($admin)->get('/admin/reports/exams/export.csv');
        $adminExamsCsv->assertStatus(200);
        $this->assertStringContainsString('Analytics Baseline Exam', $adminExamsCsv->streamedContent());

        $this->actingAs($admin)->post('/admin/settings/prune-logs')->assertRedirect();
        $this->assertSame(0, Artisan::call('logs:prune-expired'));
    }
}

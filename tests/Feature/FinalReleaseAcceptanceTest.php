<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Domain;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class FinalReleaseAcceptanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_scenarios_a_b_and_c_complete_release_candidate_workflow(): void
    {
        // ============================================================
        // SCENARIO A: Administrator creates academic structure, teacher, and student
        // ============================================================
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Prof. Amira Hassan',
            'email' => 'amira.teacher@uni.edu',
            'password' => 'StrongPass!2026A',
            'role' => UserRole::Teacher->value,
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Zainab Ali',
            'email' => 'zainab.student@uni.edu',
            'password' => 'StrongPass!2026B',
            'role' => UserRole::Student->value,
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $teacher = User::query()->where('email', 'amira.teacher@uni.edu')->firstOrFail();
        $student = User::query()->where('email', 'zainab.student@uni.edu')->firstOrFail();

        $this->actingAs($admin)->post('/admin/subjects', [
            'name' => 'Software Engineering',
            'code' => 'SE-301',
            'description' => 'Core SE principles',
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $subject = Subject::query()->where('code', 'SE-301')->firstOrFail();

        $this->actingAs($admin)->post('/admin/domains', [
            'subject_id' => $subject->id,
            'name' => 'Architecture',
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $domain = Domain::query()->where('name', 'Architecture')->firstOrFail();

        $this->actingAs($admin)->post('/admin/topics', [
            'domain_id' => $domain->id,
            'name' => 'SOLID Principles',
            'description' => 'OOP design principles',
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $topic = Topic::query()->where('name', 'SOLID Principles')->firstOrFail();

        $this->actingAs($admin)->post('/admin/classes', [
            'name' => 'BSSE Fall 2026',
            'teacher_id' => $teacher->id,
            'status' => 'active',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $class = AcademicClass::query()->where('name', 'BSSE Fall 2026')->firstOrFail();

        $this->actingAs($admin)->post("/admin/classes/{$class->id}/enroll", [
            'student_ids' => [$student->id],
        ])->assertRedirect();

        $this->assertDatabaseHas('class_students', [
            'class_id' => $class->id,
            'student_id' => $student->id,
        ]);

        // ============================================================
        // SCENARIO B: Teacher creates & imports questions, builds and assigns exam
        // ============================================================
        $bank = app(QuestionBankService::class);
        $q1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Which principle states classes should depend on abstractions?',
            'marks' => 4.00,
            'options' => ['DIP', 'LSP'],
            'correct_option' => 0,
            'explanation' => 'Dependency Inversion Principle.',
        ]);
        $q2 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Negative marking check question?',
            'marks' => 4.00,
            'options' => ['CorrectChoice', 'WrongChoice'],
            'correct_option' => 0,
        ]);
        $qWritten = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Describe SRP in one sentence.',
            'marks' => 4.00,
            'rubric_text' => 'One reason to change.',
        ]);

        // CSV import check
        $csvContent = "subject,domain,topic,difficulty,question_text,option_a,option_b,option_c,option_d,correct_option,marks,explanation,question_type,rubric_text,tags,source\n"
            ."Software Engineering,Architecture,SOLID Principles,Easy,Imported OCP prompt?,Open/Closed,Closed/Open,Open/Open,None,A,2,OCP definition,single_mcq,,solid,Audit\n";
        $csvFile = UploadedFile::fake()->createWithContent('audit_import.csv', $csvContent);
        $importResp = $this->actingAs($teacher)->post('/teacher/questions/import', ['file' => $csvFile]);
        $importResp->assertRedirect();
        parse_str((string) parse_url((string) $importResp->headers->get('Location'), PHP_URL_QUERY), $query);
        $this->actingAs($teacher)->post('/teacher/questions/import/commit', [
            'preview_token' => $query['preview'] ?? '',
        ])->assertRedirect();

        // Build & publish exam with 25% negative marking (wrong 4pt MCQ = -1.00)
        // Max = 4 + 4 + 4 = 12.00; Pass >= 50% (6.00)
        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $subject->id,
            'title' => 'SE-301 Release Audit Exam',
            'duration_seconds' => 1800,
            'start_at' => now('UTC')->subMinutes(5),
            'end_at' => now('UTC')->addHour(),
            'pass_threshold_percent' => 50.00,
            'total_marks' => 12.00,
            'negative_marking_ratio' => 0.25,
            'attempt_limit' => 1,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'secure_mode_enabled' => true,
            'release_mode' => ExamReleaseMode::Manual,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q1->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q2->current_version_id, 'marks' => 4.00, 'order_no' => 2]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $qWritten->current_version_id, 'marks' => 4.00, 'order_no' => 3]);
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        // ============================================================
        // SCENARIO C: Student starts, answers, interrupts, reconnects, submits,
        //             teacher grades written item & releases, student views result + CSV export
        // ============================================================
        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", ['readiness_confirmed' => '1'])
            ->assertRedirect();
        $attempt = Attempt::query()->where('student_id', $student->id)->where('exam_id', $exam->id)->firstOrFail();

        $aq1 = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 1)->firstOrFail();
        $aq2 = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 2)->firstOrFail();
        $aq3 = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 3)->firstOrFail();

        // Q1 correct (+4.00), Q2 wrong (-1.00), Q3 written response
        $q1Correct = $q1->currentVersion->options->firstWhere('option_text', 'DIP')->id;
        $q2Wrong = $q2->currentVersion->options->firstWhere('option_text', 'WrongChoice')->id;

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq1->id,
            'selected_option_id' => $q1Correct,
            'client_seq' => 1,
        ])->assertOk()->assertJson(['saved' => true]);

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq2->id,
            'selected_option_id' => $q2Wrong,
            'client_seq' => 1,
        ])->assertOk()->assertJson(['saved' => true]);

        // Interruption + reconnection telemetry
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
            'client_event_id' => 'evt-exit-1',
        ])->assertCreated();
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_restored',
            'client_event_id' => 'evt-restore-1',
        ])->assertCreated();

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq3->id,
            'answer_text' => 'A class should have only one reason to change.',
            'client_seq' => 1,
        ])->assertOk()->assertJson(['saved' => true]);

        // Submit attempt
        $this->actingAs($student)->post("/attempts/{$attempt->id}/submit", ['reason' => 'manual'])
            ->assertRedirect("/attempts/{$attempt->id}/confirmation");

        $attempt->refresh();
        $this->assertSame(AttemptStatus::PendingReview, $attempt->status);
        $this->assertEquals(3.00, (float) $attempt->result->objective_score); // +4.00 - 1.00 = 3.00

        // Unreleased result blocked from student (IDOR/BR-07)
        $this->actingAs($student)->get("/student/results/{$attempt->id}")->assertStatus(403);

        // Teacher grades written Q3 (3.50 / 4.00) -> total = 6.50 / 12.00 = 54.17% (Passed)
        $this->actingAs($teacher)->post("/teacher/written/{$aq3->id}/grade", [
            'marks' => 3.50,
            'feedback_text' => 'Concise and accurate SRP definition.',
        ])->assertRedirect();

        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/release")
            ->assertRedirect("/teacher/exams/{$exam->id}/results");

        // Student views released score & feedback
        $this->actingAs($student)->get("/student/results/{$attempt->id}")
            ->assertOk()
            ->assertSee('6.50 / 12.00')
            ->assertSee('Concise and accurate SRP definition.');

        // Export CSV & verify audit logs + RBAC
        $csvExport = $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/results/export.csv");
        $csvExport->assertOk();
        $this->assertStringContainsString('Zainab Ali', $csvExport->streamedContent());

        $this->actingAs($student)->get("/teacher/exams/{$exam->id}/results/export.csv")->assertStatus(403);
        $this->assertDatabaseHas('audit_logs', ['action' => 'results_released', 'entity_id' => $exam->id]);
        $this->assertDatabaseHas('activity_logs', ['attempt_id' => $attempt->id, 'event_type' => 'fullscreen_exited']);

        // Expiry reconciler command exits cleanly
        $this->assertSame(0, Artisan::call('attempts:reconcile-expired'));
    }
}

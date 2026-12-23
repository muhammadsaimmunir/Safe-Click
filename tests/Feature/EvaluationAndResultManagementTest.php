<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Evaluation\Models\TeacherFeedback;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationAndResultManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_mixed_exam_written_evaluation_grade_revision_and_result_release_workflow(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $bank = app(QuestionBankService::class);
        $mcq = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'MCQ Q1?',
            'marks' => 4,
            'options' => ['Alpha', 'Beta'],
            'correct_option' => 0,
        ]);

        $written1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Short Answer Q2?',
            'marks' => 6,
            'rubric_text' => 'Key term: acid compliance.',
        ]);

        $writtenBlank = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::LongAnswer->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'body' => 'Descriptive Q3 (left blank by student)?',
            'marks' => 10,
            'rubric_text' => 'Compare scaling strategies.',
        ]);

        // Max score = 4 + 6 + 10 = 20.00; Pass >= 50% (10.00)
        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Mixed Evaluation Exam',
            'duration_seconds' => 1800,
            'start_at' => now('UTC')->subMinutes(10),
            'end_at' => now('UTC')->addHours(2),
            'pass_threshold_percent' => 50.00,
            'total_marks' => 20.00,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'release_mode' => ExamReleaseMode::Manual,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $mcq->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $written1->current_version_id, 'marks' => 6.00, 'order_no' => 2]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $writtenBlank->current_version_id, 'marks' => 10.00, 'order_no' => 3]);

        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        // Student starts attempt, answers MCQ correctly (+4) and Q2 written, leaves Q3 blank, submits
        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", ['readiness_confirmed' => '1']);
        $attempt = Attempt::query()->firstOrFail();

        $aqMcq = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 1)->firstOrFail();
        $aqWritten1 = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 2)->firstOrFail();
        $aqWrittenBlank = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 3)->firstOrFail();

        $correctOpt = $mcq->currentVersion->options->firstWhere('option_text', 'Alpha')->id;
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqMcq->id,
            'selected_option_id' => $correctOpt,
            'client_seq' => 1,
        ])->assertStatus(200);

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqWritten1->id,
            'answer_text' => 'Transactions require atomicity and isolation.',
            'client_seq' => 1,
        ])->assertStatus(200);

        $this->actingAs($student)->post("/attempts/{$attempt->id}/submit", ['reason' => 'manual'])->assertRedirect("/attempts/{$attempt->id}/confirmation");

        $attempt->refresh();
        $this->assertSame(AttemptStatus::PendingReview, $attempt->status);
        $this->assertNull($attempt->result->written_score);
        $this->assertNull($attempt->result->is_passed);
        $this->assertNull($attempt->result->released_at);

        // Student blocked from viewing unreleased result; cannot release pending exam
        $this->actingAs($student)->get("/student/results/{$attempt->id}")->assertStatus(403);
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/release")->assertSessionHasErrors('release');

        // Unauthorized roles blocked from grading & result endpoints
        $this->actingAs($student)->get('/teacher/evaluation')->assertStatus(403);
        $this->actingAs($otherTeacher)->post("/teacher/written/{$aqWritten1->id}/grade", ['marks' => 5])->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/exams/{$exam->id}/results")->assertStatus(403);
        $this->actingAs($otherTeacher)->post("/teacher/exams/{$exam->id}/release")->assertStatus(403);
        $this->actingAs($otherTeacher)->post("/teacher/exams/{$exam->id}/recalculate")->assertStatus(403);

        // Teacher opens Written Evaluation queue (shows rubric + student response + 2 pending written items including blank Q3!)
        $this->actingAs($teacher)->get("/teacher/evaluation?exam_id={$exam->id}")
            ->assertStatus(200)
            ->assertSee('Key term: acid compliance.')
            ->assertSee('Transactions require atomicity and isolation.')
            ->assertSee('0 / 2 graded');

        // Reject out-of-bounds marks (-1 and > max)
        $this->actingAs($teacher)->post("/teacher/written/{$aqWritten1->id}/grade", ['marks' => -0.5])->assertSessionHasErrors('marks');
        $this->actingAs($teacher)->post("/teacher/written/{$aqWritten1->id}/grade", ['marks' => 7.0])->assertSessionHasErrors('marks');

        // Grade Q2 (4.5 / 6) -> partially graded, attempt remains pending_review (since Q3 blank still ungraded!)
        $this->actingAs($teacher)->post("/teacher/written/{$aqWritten1->id}/grade", [
            'marks' => 4.5,
            'feedback_text' => 'Good start, explain durability too.',
        ])->assertRedirect();

        $attempt->refresh();
        $this->assertSame(AttemptStatus::PendingReview, $attempt->status);
        $this->assertNull($attempt->result->written_score);
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/results")
            ->assertStatus(200)
            ->assertSee('Pending Grading');

        // Grade unanswered Q3 (0.00 + note) -> all written items graded -> transitions to Graded!
        $this->actingAs($teacher)->post("/teacher/written/{$aqWrittenBlank->id}/grade", [
            'marks' => 0,
            'feedback_text' => 'Question left unanswered.',
        ])->assertRedirect();

        $attempt->refresh();
        // Score: MCQ 4 + Q2 4.5 + Q3 0 = 8.50 / 20.00 = 42.50% < 50% (Not Passed)
        $this->assertSame(AttemptStatus::Graded, $attempt->status);
        $this->assertEquals(4.50, (float) $attempt->result->written_score);
        $this->assertEquals(8.50, (float) $attempt->result->total_score);
        $this->assertEquals(42.50, (float) $attempt->result->percentage);
        $this->assertFalse($attempt->result->is_passed);
        $this->assertNull($attempt->result->released_at);

        // Preview before release
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/results/preview")
            ->assertStatus(200)
            ->assertSee('Ready to Release: 1')
            ->assertSee('8.50 / 20.00');

        // Release exam results -> student can now view score & feedback, while otherStudent still gets 403
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/release")
            ->assertRedirect("/teacher/exams/{$exam->id}/results");

        $this->assertSame(AttemptStatus::Released, $attempt->fresh()->status);
        $this->assertDatabaseHas('audit_logs', ['action' => 'results_released', 'entity_id' => $exam->id]);

        $this->actingAs($student)->get("/student/results/{$attempt->id}")
            ->assertStatus(200)
            ->assertSee('8.50 / 20.00')
            ->assertSee('Good start, explain durability too.')
            ->assertSee('Not Passed');

        $this->actingAs($otherStudent)->get("/student/results/{$attempt->id}")->assertStatus(403);

        // Teacher revises released grade on Q2 (4.5 -> 6.0) -> total becomes 10.00 / 20.00 = 50.00% -> Passed + audited!
        $this->actingAs($teacher)->post("/teacher/written/{$aqWritten1->id}/grade", [
            'marks' => 6.0,
            'feedback_text' => 'Full marks awarded upon re-review.',
        ])->assertRedirect();

        $attempt->refresh();
        $this->assertEquals(10.00, (float) $attempt->result->total_score);
        $this->assertEquals(50.00, (float) $attempt->result->percentage);
        $this->assertTrue($attempt->result->is_passed);
        $this->assertDatabaseHas('audit_logs', ['action' => 'grade_overridden', 'entity_id' => $attempt->id]);
        $this->assertSame(1, ExamResult::query()->where('attempt_id', $attempt->id)->count());
        $this->assertSame(2, TeacherFeedback::query()->count());

        // Audited recalculation preserves single result row and logs audit entry
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/recalculate")
            ->assertRedirect("/teacher/exams/{$exam->id}/results");
        $this->assertDatabaseHas('audit_logs', ['action' => 'results_recalculated', 'entity_id' => $exam->id]);
    }
}

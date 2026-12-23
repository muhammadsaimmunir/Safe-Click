<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class StudentExamEngineTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_student_exam_lifecycle_key_stripping_autosave_recovery_and_idempotent_submission(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $bank = app(QuestionBankService::class);
        $mcqSingle = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Which traversal visits root before children?',
            'marks' => 4,
            'explanation' => 'SECRET_EXPLANATION_DO_NOT_LEAK',
            'options' => ['Preorder', 'Inorder', 'Postorder'],
            'correct_option' => 0,
        ]);

        $mcqMulti = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::MultiMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Select prime numbers.',
            'marks' => 4,
            'options' => ['2', '3', '4'],
            'correct_options' => [0, 1],
        ]);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Data Structures Assessment',
            'duration_seconds' => 1800,
            'start_at' => now('UTC')->subMinutes(15),
            'end_at' => now('UTC')->addHours(2),
            'attempt_limit' => 1,
            'pass_threshold_percent' => 50.00,
            'total_marks' => 8.00,
            'negative_marking_ratio' => 0.25,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'release_mode' => ExamReleaseMode::ImmediateObjective,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $mcqSingle->current_version_id, 'marks' => 4.00, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $mcqMulti->current_version_id, 'marks' => 4.00, 'order_no' => 2]);

        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        // Student dashboard & assigned list show open exam; unassigned student gets 403
        $this->actingAs($student)->get('/student/dashboard')->assertStatus(200)->assertSee('Data Structures Assessment');
        $this->actingAs($student)->get('/student/exams')->assertStatus(200)->assertSee('Data Structures Assessment');
        $this->actingAs($otherStudent)->get("/student/exams/{$exam->id}/instructions")->assertStatus(403);

        // Instructions page renders disclosures; Start Exam requires readiness_confirmed checkbox
        $this->actingAs($student)->get("/student/exams/{$exam->id}/instructions")
            ->assertStatus(200)
            ->assertSee('Data Structures Assessment');

        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", [])
            ->assertSessionHasErrors('readiness_confirmed');

        // Start Exam creates persistent attempt + question/option ordering
        $startResp = $this->actingAs($student)->post("/student/exams/{$exam->id}/start", [
            'readiness_confirmed' => '1',
        ]);
        $attempt = Attempt::query()->firstOrFail();
        $startResp->assertRedirect("/attempts/{$attempt->id}");
        $this->assertSame(2, AttemptQuestion::query()->where('attempt_id', $attempt->id)->count());

        // Duplicate Start Exam resumes the EXACT SAME in_progress attempt (never creates attempt #2)
        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", [
            'readiness_confirmed' => '1',
        ])->assertRedirect("/attempts/{$attempt->id}");
        $this->assertSame(1, Attempt::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->count());

        // Unassigned otherStudent gets 403 on every attempt endpoint (IDOR protection)
        $this->actingAs($otherStudent)->get("/attempts/{$attempt->id}")->assertStatus(403);
        $this->actingAs($otherStudent)->getJson("/attempts/{$attempt->id}/questions")->assertStatus(403);
        $this->actingAs($otherStudent)->postJson("/attempts/{$attempt->id}/submit")->assertStatus(403);

        // BR-02: Exam Room HTML & JSON must NEVER contain answer keys or explanations
        $roomHtml = $this->actingAs($student)->get("/attempts/{$attempt->id}");
        $roomHtml->assertStatus(200)
            ->assertDontSee('is_correct')
            ->assertDontSee('SECRET_EXPLANATION_DO_NOT_LEAK');

        $payloadResp = $this->actingAs($student)->getJson("/attempts/{$attempt->id}/questions");
        $payloadResp->assertStatus(200);
        $rawJson = $payloadResp->getContent();
        $this->assertStringNotContainsString('is_correct', $rawJson);
        $this->assertStringNotContainsString('SECRET_EXPLANATION_DO_NOT_LEAK', $rawJson);

        // BR-03: Persistent ordering across multiple requests
        $firstOrder = collect($payloadResp->json('questions'))->pluck('attempt_question_id')->all();
        $secondPayload = $this->actingAs($student)->getJson("/attempts/{$attempt->id}/questions")->assertStatus(200);
        $this->assertSame($firstOrder, collect($secondPayload->json('questions'))->pluck('attempt_question_id')->all());

        // Locate attempt questions cleanly
        $aqSingle = AttemptQuestion::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_version_id', $mcqSingle->current_version_id)
            ->firstOrFail();
        $aqMulti = AttemptQuestion::query()
            ->where('attempt_id', $attempt->id)
            ->where('question_version_id', $mcqMulti->current_version_id)
            ->firstOrFail();

        $preorderOptId = $mcqSingle->currentVersion->options->firstWhere('option_text', 'Preorder')->id;
        $inorderOptId = $mcqSingle->currentVersion->options->firstWhere('option_text', 'Inorder')->id;
        $prime2Id = $mcqMulti->currentVersion->options->firstWhere('option_text', '2')->id;
        $prime3Id = $mcqMulti->currentVersion->options->firstWhere('option_text', '3')->id;

        // Reject fabricated / foreign option ID
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqSingle->id,
            'selected_option_id' => $prime2Id,
            'client_seq' => 1,
        ])->assertStatus(422);

        // Autosave valid responses + mark for review
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqSingle->id,
            'selected_option_id' => $preorderOptId,
            'is_marked_for_review' => true,
            'client_seq' => 2,
        ])->assertStatus(200)->assertJson(['saved' => true, 'client_seq' => 2]);

        // Stale autosave (client_seq = 1) must NOT overwrite Inorder over Preorder
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqSingle->id,
            'selected_option_id' => $inorderOptId,
            'client_seq' => 1,
        ])->assertStatus(200)->assertJson(['saved' => false, 'stale_ignored' => true]);

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqMulti->id,
            'selected_option_ids' => [$prime2Id, $prime3Id],
            'client_seq' => 1,
        ])->assertStatus(200)->assertJson(['saved' => true]);

        // Toggle mark-for-review & verify refresh restores saved state
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/questions/{$aqMulti->id}/review", [
            'is_marked_for_review' => true,
        ])->assertStatus(200)->assertJson(['is_marked_for_review' => true]);

        $refreshed = $this->actingAs($student)->getJson("/attempts/{$attempt->id}/questions")->assertStatus(200);
        $this->assertSame(2, $refreshed->json('answered_count'));
        $this->assertSame(2, $refreshed->json('marked_count'));

        // Unauthenticated / session-expired autosave cannot modify DB
        auth()->logout();
        $this->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqSingle->id,
            'selected_option_id' => $inorderOptId,
            'client_seq' => 99,
        ])->assertStatus(401);

        // Re-authenticate student -> recovered answer is still Preorder
        $this->actingAs($student);
        $this->assertSame(
            $preorderOptId,
            Answer::query()->where('attempt_question_id', $aqSingle->id)->firstOrFail()->selected_option_id
        );

        // Submit + duplicate submit idempotency (BR-06)
        $sub1 = $this->actingAs($student)->postJson("/attempts/{$attempt->id}/submit", ['reason' => 'manual']);
        $sub1->assertStatus(200)->assertJson(['status' => 'released']);
        $firstSubmittedAt = $attempt->fresh()->submitted_at?->toIso8601String();

        $sub2 = $this->actingAs($student)->postJson("/attempts/{$attempt->id}/submit", ['reason' => 'manual']);
        $sub2->assertStatus(200)->assertJson(['status' => 'released']);

        $this->assertSame(1, ExamResult::query()->where('attempt_id', $attempt->id)->count());
        $this->assertSame($firstSubmittedAt, $attempt->fresh()->submitted_at?->toIso8601String());

        $result = ExamResult::query()->where('attempt_id', $attempt->id)->firstOrFail();
        $this->assertEquals(8.00, (float) $result->total_score);
        $this->assertTrue($result->is_passed);

        // Post-submission answer edit rejected 409
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aqSingle->id,
            'selected_option_id' => $inorderOptId,
            'client_seq' => 100,
        ])->assertStatus(409);

        // Confirmation, History & Released Result detail render; attempt limit now blocks new attempt
        $this->actingAs($student)->get("/attempts/{$attempt->id}/confirmation")->assertStatus(200)->assertSee('Immediate Objective Result Released');
        $this->actingAs($student)->get('/student/attempts')->assertStatus(200)->assertSee('Data Structures Assessment');
        $this->actingAs($student)->get('/student/results')->assertStatus(200)->assertSee('8.00 / 8.00');
        $this->actingAs($student)->get("/student/results/{$attempt->id}")->assertStatus(200)->assertSee('100.0%');
        $this->actingAs($otherStudent)->get("/student/results/{$attempt->id}")->assertStatus(403);

        // Attempt limit exhausted -> start redirects back with error
        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", [
            'readiness_confirmed' => '1',
        ])->assertRedirect("/student/exams/{$exam->id}/instructions")->assertSessionHas('error');
    }

    public function test_written_questions_stay_pending_review_unreleased_and_cron_command_reconciles_expired(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $bank = app(QuestionBankService::class);
        $written = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::LongAnswer->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'body' => 'Explain CAP theorem trade-offs.',
            'marks' => 10,
            'rubric_text' => 'TEACHER_SECRET_RUBRIC',
        ]);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'duration_seconds' => 1800,
            'start_at' => '2026-12-12 09:00:00',
            'end_at' => '2026-12-12 11:00:00',
            'total_marks' => 10.00,
            'release_mode' => ExamReleaseMode::ImmediateObjective,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $written->current_version_id, 'marks' => 10.00, 'order_no' => 1]);
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 09:30:00';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };
        $this->app->instance(ServerClockInterface::class, $clock);

        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", ['readiness_confirmed' => '1']);
        $attempt = Attempt::query()->firstOrFail();
        $aq = AttemptQuestion::query()->where('attempt_id', $attempt->id)->firstOrFail();

        // Rubric must never leak into exam room payload
        $this->actingAs($student)->getJson("/attempts/{$attempt->id}/questions")
            ->assertStatus(200)
            ->assertDontSee('TEACHER_SECRET_RUBRIC');

        // Save written text
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq->id,
            'answer_text' => 'Partition tolerance forces choosing consistency or availability.',
            'client_seq' => 1,
        ])->assertStatus(200);

        // Advance past deadline and run cron reconciliation command
        $clock->iso = '2026-12-12 10:05:00';
        Artisan::call('attempts:reconcile-expired');

        $attempt->refresh();
        $this->assertSame(AttemptStatus::PendingReview, $attempt->status);
        $this->assertSame('cron_reconciled', $attempt->submission_reason);
        $this->assertNull($attempt->result->written_score);
        $this->assertNull($attempt->result->released_at);

        // Unreleased result cannot be viewed directly by student (BR-07)
        $this->actingAs($student)->get("/student/results/{$attempt->id}")->assertStatus(403);
        $this->actingAs($student)->get("/attempts/{$attempt->id}/confirmation")
            ->assertStatus(200)
            ->assertSee('awaiting instructor grading');
    }
}

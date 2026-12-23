<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Services\AttemptInitializationService;
use App\Modules\AttemptEngine\Services\AttemptQueryService;
use App\Modules\AttemptEngine\Services\AttemptSubmissionService;
use App\Modules\AttemptEngine\Services\AutosaveService;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\Examination\Services\ExamEligibilityService;
use App\Modules\Governance\Contracts\AuditLoggerInterface;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttemptLifecycleAndDeadlineTest extends TestCase
{
    use RefreshDatabase;

    public function test_authoritative_deadline_caps_duration_at_exam_end_rejects_late_autosave_and_cron_reconciles(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $bank = app(QuestionBankService::class);
        $q1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Authoritative clock check?',
            'marks' => 4,
            'options' => ['Wrong', 'Correct'],
            'correct_option' => 1,
        ]);

        // Exam has 60-minute duration, but window closes in 10 minutes at 10:10:00
        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'duration_seconds' => 3600,
            'start_at' => '2026-12-12 09:00:00',
            'end_at' => '2026-12-12 10:10:00',
            'attempt_limit' => 2,
            'release_mode' => ExamReleaseMode::ImmediateObjective,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_version_id' => $q1->current_version_id,
            'marks' => 4.00,
            'order_no' => 1,
        ]);

        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 10:00:00';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };
        $this->app->instance(ServerClockInterface::class, $clock);

        $eligibility = new ExamEligibilityService($clock, app(ExamAssignmentService::class));
        $submission = app(AttemptSubmissionService::class);
        $initializer = new AttemptInitializationService($eligibility, $submission, app(AuditLoggerInterface::class), $clock);
        $autosave = new AutosaveService($submission, $clock);
        $queries = new AttemptQueryService($submission, $clock);

        // Started at 10:00:00 -> effective_end_at must be capped at exam.end_at (10:10:00), not 11:00:00
        $attempt = $initializer->startOrResume($student, $exam);
        $this->assertSame('2026-12-12 10:10:00', $attempt->effective_end_at->format('Y-m-d H:i:s'));

        $aq = $attempt->attemptQuestions()->firstOrFail();
        $wrongOptId = $q1->currentVersion->options->firstWhere('option_text', 'Wrong')->id;
        $correctOptId = $q1->currentVersion->options->firstWhere('option_text', 'Correct')->id;

        // Valid save at 10:05:00
        $clock->iso = '2026-12-12 10:05:00';
        $saveRes = $autosave->saveAnswer($student, $attempt, [
            'attempt_question_id' => $aq->id,
            'selected_option_id' => $correctOptId,
            'client_seq' => 2,
        ]);
        $this->assertTrue($saveRes['saved']);
        $this->assertSame(300, $saveRes['remaining_seconds']);

        // Stale revision client_seq = 1 arriving late must NOT overwrite client_seq = 2
        $staleRes = $autosave->saveAnswer($student, $attempt, [
            'attempt_question_id' => $aq->id,
            'selected_option_id' => $wrongOptId,
            'client_seq' => 1,
        ]);
        $this->assertFalse($staleRes['saved']);
        $this->assertTrue($staleRes['stale_ignored']);
        $this->assertSame($correctOptId, $aq->answer()->first()->selected_option_id);

        // Advance clock past effective_end_at (10:10:01) -> autosave rejected 409 AND auto-submits!
        $clock->iso = '2026-12-12 10:10:01';
        $expiredRes = $autosave->saveAnswer($student, $attempt, [
            'attempt_question_id' => $aq->id,
            'selected_option_id' => $wrongOptId,
            'client_seq' => 3,
        ]);
        $this->assertSame(409, $expiredRes['statusCode']);
        $this->assertSame('deadline_expired', $expiredRes['error']);

        // Kept earlier valid answer (4.00/4.00) and finalized with exactly 1 result
        $attempt->refresh();
        $this->assertTrue($attempt->status->isFinalized());
        $this->assertSame(AttemptStatus::Released, $attempt->status);
        $this->assertSame(1, ExamResult::query()->where('attempt_id', $attempt->id)->count());
        $this->assertEquals(4.00, (float) $attempt->result->total_score);

        // Reconciler command sweeps another expired disconnected attempt cleanly
        $exam->update(['end_at' => '2026-12-12 11:00:00']);
        $clock->iso = '2026-12-12 10:20:00';
        $attempt2 = $initializer->startOrResume($student, $exam);
        $this->assertSame(2, $attempt2->attempt_number);

        $clock->iso = '2026-12-12 11:05:00';
        $reconciledCount = $queries->reconcileAllExpiredAttempts();
        $this->assertSame(1, $reconciledCount);
        $this->assertSame(AttemptStatus::Released, $attempt2->fresh()->status);
    }
}

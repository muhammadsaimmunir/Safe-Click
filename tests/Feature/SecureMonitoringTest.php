<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\Monitoring\Models\ActivityLog;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecureMonitoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_telemetry_validation_deduplication_flagging_rate_limit_and_teacher_monitoring(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $otherStudent = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $q = app(QuestionBankService::class)->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Secure mode sample question?',
            'marks' => 2,
            'options' => ['Yes', 'No'],
            'correct_option' => 0,
        ]);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Monitored Assessment',
            'duration_seconds' => 1800,
            'start_at' => '2026-12-12 09:00:00',
            'end_at' => '2026-12-12 11:00:00',
            'secure_mode_enabled' => true,
            'settings_json' => [
                'restrict_copy_paste' => true,
                'restrict_context_menu' => true,
                'interruption_countdown_seconds' => 10,
                'timer_continues_during_interruption' => true,
                'interruption_flag_threshold' => 2,
            ],
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q->current_version_id, 'marks' => 2.00, 'order_no' => 1]);
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 09:10:00';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };
        $this->app->instance(ServerClockInterface::class, $clock);

        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", ['readiness_confirmed' => '1']);
        $attempt = Attempt::query()->firstOrFail();
        $originalDeadline = $attempt->effective_end_at->format('Y-m-d H:i:s');

        // Reject fabricated unknown event types and cross-student event injection
        $this->actingAs($otherStudent)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
        ])->assertStatus(403);

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fabricated_cheat_signal',
        ])->assertStatus(422);

        // Log first fullscreen_exited with untrusted extra keys stripped
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
            'client_event_id' => 'evt-exit-1',
            'details' => [
                'countdown_seconds' => 10,
                'malicious_override' => 'forged',
            ],
        ])->assertStatus(201)->assertJson([
            'logged' => true,
            'deduplicated' => false,
            'interruption_count' => 1,
            'flagged_for_review' => false,
        ]);

        $storedLog = ActivityLog::query()->firstOrFail();
        $this->assertArrayNotHasKey('malicious_override', $storedLog->details_json ?? []);

        // Duplicate client_event_id deduplicates cleanly
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
            'client_event_id' => 'evt-exit-1',
        ])->assertStatus(200)->assertJson(['deduplicated' => true, 'interruption_count' => 1]);

        // Rapid burst within 2 seconds without client_event_id also deduplicates
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
        ])->assertStatus(200)->assertJson(['deduplicated' => true, 'interruption_count' => 1]);

        // Restore fullscreen after 15 seconds: default policy keeps effective_end_at unchanged
        $clock->iso = '2026-12-12 09:10:15';
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_restored',
            'client_event_id' => 'evt-restore-1',
        ])->assertStatus(201);
        $this->assertSame($originalDeadline, $attempt->fresh()->effective_end_at->format('Y-m-d H:i:s'));

        // Second distinct exit triggers soft review cue (threshold = 2) WITHOUT auto-failing or terminating attempt
        $clock->iso = '2026-12-12 09:11:00';
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
            'client_event_id' => 'evt-exit-2',
        ])->assertStatus(201)->assertJson([
            'interruption_count' => 2,
            'flagged_for_review' => true,
        ]);

        $attempt->refresh();
        $this->assertSame(AttemptStatus::InProgress, $attempt->status);
        $this->assertTrue($attempt->flagged_for_review);

        // Teacher authorization & live monitoring dashboard + poll + timeline + review notes
        $this->actingAs($student)->get('/teacher/attempts')->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/exams/{$exam->id}/attempts")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/attempts/{$attempt->id}")->assertStatus(403);
        $this->actingAs($otherTeacher)->get("/teacher/attempts/poll?exam_id={$exam->id}")->assertStatus(403);

        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/attempts")
            ->assertStatus(200)
            ->assertSee('never automatic proof of misconduct')
            ->assertSee('Review Suggested');

        $this->actingAs($teacher)->getJson("/teacher/attempts/poll?exam_id={$exam->id}")
            ->assertStatus(200)
            ->assertJsonPath('kpis.flagged', 1)
            ->assertJsonPath('rows.0.interruption_count', 2);

        $this->actingAs($teacher)->get("/teacher/attempts/{$attempt->id}")
            ->assertStatus(200)
            ->assertSee('Fullscreen Exited');

        $this->actingAs($teacher)->post("/teacher/attempts/{$attempt->id}/review-note", [
            'review_notes' => 'Student reported accidental ESC key press.',
        ])->assertRedirect("/teacher/attempts/{$attempt->id}");

        $this->assertSame('Student reported accidental ESC key press.', $attempt->fresh()->review_notes);

        // Rate limiting blocks flooding past 60 events/min
        for ($i = 0; $i < 60; $i++) {
            $resp = $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
                'event_type' => 'visibility_hidden',
            ]);
            if ($resp->getStatusCode() === 429) {
                $this->assertSame(429, $resp->getStatusCode());

                return;
            }
        }
        $this->fail('Expected rate limiter (429) after 60 rapid telemetry requests.');
    }

    public function test_alternative_pause_timer_policy_adjusts_deadline_capped_at_exam_window(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($student->id);

        $q = app(QuestionBankService::class)->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Pause policy test?',
            'marks' => 1,
            'options' => ['A', 'B'],
            'correct_option' => 0,
        ]);

        // Exam explicitly sets timer_continues_during_interruption = false; window closes at 10:00:00
        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'duration_seconds' => 600,
            'start_at' => '2026-12-12 09:00:00',
            'end_at' => '2026-12-12 10:00:00',
            'settings_json' => [
                'timer_continues_during_interruption' => false,
                'interruption_flag_threshold' => 3,
            ],
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q->current_version_id, 'marks' => 1.00, 'order_no' => 1]);
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 09:40:00';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };
        $this->app->instance(ServerClockInterface::class, $clock);

        $this->actingAs($student)->post("/student/exams/{$exam->id}/start", ['readiness_confirmed' => '1']);
        $attempt = Attempt::query()->firstOrFail();
        // Initial deadline: 09:50:00
        $this->assertSame('2026-12-12 09:50:00', $attempt->effective_end_at->format('Y-m-d H:i:s'));

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_exited',
            'client_event_id' => 'pause-1',
        ])->assertStatus(201);

        // Restores 20 seconds later -> deadline shifts by 20s to 09:50:20
        $clock->iso = '2026-12-12 09:40:20';
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/events", [
            'event_type' => 'fullscreen_restored',
            'client_event_id' => 'resume-1',
        ])->assertStatus(201);

        $attempt->refresh();
        $this->assertSame('2026-12-12 09:50:20', $attempt->effective_end_at->format('Y-m-d H:i:s'));
        $this->assertSame(20, (int) $attempt->paused_seconds);
    }
}

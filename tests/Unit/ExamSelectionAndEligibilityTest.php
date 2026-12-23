<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Exceptions\InsufficientQuestionPoolException;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\Examination\Services\ExamEligibilityService;
use App\Modules\Examination\Services\ExamQuestionSelectionService;
use App\Modules\Examination\Strategies\ManualQuestionSelectionStrategy;
use App\Modules\Examination\Strategies\RuleBasedRandomSelectionStrategy;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use App\Modules\Shared\Contracts\ServerClockInterface;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamSelectionAndEligibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_selection_service_combines_manual_and_random_pools_without_duplicates_and_rejects_shortfalls(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $topic = Topic::factory()->create();
        $bank = app(QuestionBankService::class);

        $q1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Manual Q1?',
            'marks' => 2,
            'options' => ['A', 'B'],
            'correct_option' => 0,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            $bank->createQuestion($teacher, [
                'topic_id' => $topic->id,
                'type' => QuestionType::SingleMcq->value,
                'difficulty' => QuestionDifficulty::Medium->value,
                'body' => "Pool Medium Q{$i}?",
                'marks' => 1,
                'options' => ['Opt 1', 'Opt 2'],
                'correct_option' => 1,
            ]);
        }

        // Archived or other teacher's questions must never satisfy the teacher's pool
        $archived = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Archived Pool Q?',
            'marks' => 1,
            'options' => ['A', 'B'],
            'correct_option' => 0,
        ]);
        $bank->toggleArchive($teacher, $archived);

        $bank->createQuestion($otherTeacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Other Teacher Q?',
            'marks' => 1,
            'options' => ['A', 'B'],
            'correct_option' => 0,
        ]);

        $service = new ExamQuestionSelectionService(
            new ManualQuestionSelectionStrategy,
            new RuleBasedRandomSelectionStrategy,
        );

        $selected = $service->buildExamQuestionSet(
            $teacher,
            [['question_id' => $q1->id, 'marks' => 4.0]],
            [[
                'topic_id' => $topic->id,
                'difficulty' => 'medium',
                'question_type' => 'single_mcq',
                'question_count' => 2,
                'marks_per_question' => 2.5,
            ]]
        );

        $this->assertCount(3, $selected);
        $this->assertCount(3, $selected->pluck('questionId')->unique());
        $this->assertSame(9.0, $service->computeTotalMarks($selected));

        // Requesting 4 medium questions when only 3 active teacher-owned questions exist must throw
        $this->expectException(InsufficientQuestionPoolException::class);
        $service->buildExamQuestionSet(
            $teacher,
            [],
            [[
                'topic_id' => $topic->id,
                'difficulty' => 'medium',
                'question_type' => 'single_mcq',
                'question_count' => 4,
            ]]
        );
    }

    public function test_eligibility_service_enforces_assignment_utc_window_boundaries_and_attempt_limits(): void
    {
        $teacher = User::factory()->teacher()->create();
        $assignedStudent = User::factory()->student()->create();
        $unassignedStudent = User::factory()->student()->create();

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach($assignedStudent->id);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'status' => ExamStatus::Published,
            'start_at' => '2026-12-12 10:00:00',
            'end_at' => '2026-12-12 12:00:00',
            'attempt_limit' => 2,
        ]);

        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $clock = new class implements ServerClockInterface
        {
            public string $iso = '2026-12-12 09:59:59';

            public function nowUtc(): DateTimeImmutable
            {
                return new DateTimeImmutable($this->iso, new DateTimeZone('UTC'));
            }
        };

        $eligibility = new ExamEligibilityService($clock, app(ExamAssignmentService::class));

        // Before start_at -> upcoming
        $resUpcoming = $eligibility->evaluateAccess($exam, $assignedStudent);
        $this->assertFalse($resUpcoming->eligible);
        $this->assertSame('upcoming', $resUpcoming->windowState);

        // Unassigned student denied even inside window
        $clock->iso = '2026-12-12 10:30:00';
        $resUnassigned = $eligibility->evaluateAccess($exam, $unassignedStudent);
        $this->assertFalse($resUnassigned->eligible);
        $this->assertSame('unassigned', $resUnassigned->windowState);

        // Inside window & attempts remaining
        $resOpen = $eligibility->evaluateAccess($exam, $assignedStudent, completedAttemptsCount: 1);
        $this->assertTrue($resOpen->eligible);
        $this->assertSame(1, $resOpen->remainingAttempts);

        // Exhausted attempts blocked unless active in_progress attempt exists
        $resExhausted = $eligibility->evaluateAccess($exam, $assignedStudent, completedAttemptsCount: 2, hasInProgressAttempt: false);
        $this->assertFalse($resExhausted->eligible);
        $this->assertSame('exhausted', $resExhausted->windowState);

        $resResume = $eligibility->evaluateAccess($exam, $assignedStudent, completedAttemptsCount: 2, hasInProgressAttempt: true);
        $this->assertTrue($resResume->eligible);
        $this->assertTrue($resResume->canResumeInProgress);

        // Exact end_at boundary -> closed
        $clock->iso = '2026-12-12 12:00:00';
        $resClosed = $eligibility->evaluateAccess($exam, $assignedStudent);
        $this->assertFalse($resClosed->eligible);
        $this->assertSame('closed', $resClosed->windowState);
    }
}

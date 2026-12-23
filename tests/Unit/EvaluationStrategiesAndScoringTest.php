<?php

namespace Tests\Unit;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Domain\AttemptStatus;
use App\Modules\AttemptEngine\Models\Answer;
use App\Modules\AttemptEngine\Models\Attempt;
use App\Modules\AttemptEngine\Models\AttemptOptionOrder;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Services\AttemptSubmissionService;
use App\Modules\Evaluation\Models\ExamResult;
use App\Modules\Evaluation\Services\ResultRecalculationService;
use App\Modules\Evaluation\Strategies\ExactMatchObjectiveMarkingStrategy;
use App\Modules\Evaluation\Strategies\MultiSelectMarkingStrategy;
use App\Modules\Evaluation\Strategies\SingleChoiceMarkingStrategy;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\QuestionVersion;
use App\Modules\QuestionBank\Services\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EvaluationStrategiesAndScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_single_and_multi_select_strategies_handle_correct_wrong_unanswered_and_negative_rounding(): void
    {
        $teacher = User::factory()->teacher()->create();
        $topic = Topic::factory()->create();
        $bank = app(QuestionBankService::class);

        $singleQ = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Single strategy check?',
            'marks' => 3,
            'options' => ['Right', 'Wrong'],
            'correct_option' => 0,
        ]);

        $multiQ = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::MultiMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Multi strategy check?',
            'marks' => 4,
            'options' => ['A', 'B', 'C'],
            'correct_options' => [0, 2],
        ]);

        $sv = $singleQ->currentVersion;
        $sRight = $sv->options->firstWhere('option_text', 'Right')->id;
        $sWrong = $sv->options->firstWhere('option_text', 'Wrong')->id;

        $mv = $multiQ->currentVersion;
        $mA = $mv->options->firstWhere('option_text', 'A')->id;
        $mB = $mv->options->firstWhere('option_text', 'B')->id;
        $mC = $mv->options->firstWhere('option_text', 'C')->id;

        $singleStrategy = new SingleChoiceMarkingStrategy;
        $this->assertSame(3.0, $singleStrategy->score($sv, [$sRight], 3.0, 0.3333));
        $this->assertSame(0.0, $singleStrategy->score($sv, [], 3.0, 0.3333));
        $this->assertSame(-1.0, $singleStrategy->score($sv, [$sWrong], 3.0, 0.3333));

        $multiStrategy = new MultiSelectMarkingStrategy;
        $this->assertSame(4.0, $multiStrategy->score($mv, [$mC, $mA], 4.0, 0.25));
        $this->assertSame(0.0, $multiStrategy->score($mv, [], 4.0, 0.25));
        $this->assertSame(-1.0, $multiStrategy->score($mv, [$mA], 4.0, 0.25)); // Partial gets penalized
        $this->assertSame(-1.0, $multiStrategy->score($mv, [$mA, $mB, $mC], 4.0, 0.25));

        // Dispatcher delegates consistently
        $dispatcher = new ExactMatchObjectiveMarkingStrategy($singleStrategy, $multiStrategy);
        $this->assertSame(3.0, $dispatcher->score($sv, [$sRight], 3.0, 0.25));
        $this->assertSame(4.0, $dispatcher->score($mv, [$mA, $mC], 4.0, 0.25));
    }

    public function test_score_floor_percentage_pass_threshold_and_immutable_question_version_protection(): void
    {
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $topic = Topic::factory()->create();
        $bank = app(QuestionBankService::class);

        $q1 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Immutable v1 question?',
            'marks' => 3,
            'options' => ['RightV1', 'WrongV1'],
            'correct_option' => 0,
        ]);

        $q2 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Medium->value,
            'body' => 'Second question?',
            'marks' => 3,
            'options' => ['Right2', 'Wrong2'],
            'correct_option' => 0,
        ]);

        $v1 = QuestionVersion::findOrFail($q1->current_version_id);
        $v1WrongId = $v1->options->firstWhere('option_text', 'WrongV1')->id;
        $v2WrongId = $q2->currentVersion->options->firstWhere('option_text', 'Wrong2')->id;

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'pass_threshold_percent' => 50.00,
            'negative_marking_ratio' => 0.50,
            'release_mode' => ExamReleaseMode::Manual,
            'status' => ExamStatus::Published,
        ]);

        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $v1->id, 'marks' => 3.00, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q2->current_version_id, 'marks' => 3.00, 'order_no' => 2]);

        $attempt = Attempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'attempt_number' => 1,
            'started_at' => now('UTC')->subMinutes(5),
            'effective_end_at' => now('UTC')->addMinutes(25),
            'status' => AttemptStatus::InProgress->value,
            'active_lock_flag' => 1,
        ]);

        $aq1 = AttemptQuestion::create(['attempt_id' => $attempt->id, 'question_version_id' => $v1->id, 'marks' => 3.00, 'order_no' => 1]);
        $aq2 = AttemptQuestion::create(['attempt_id' => $attempt->id, 'question_version_id' => $q2->current_version_id, 'marks' => 3.00, 'order_no' => 2]);
        AttemptOptionOrder::create(['attempt_question_id' => $aq1->id, 'question_option_id' => $v1WrongId, 'display_order' => 1]);
        AttemptOptionOrder::create(['attempt_question_id' => $aq2->id, 'question_option_id' => $v2WrongId, 'display_order' => 1]);

        // Student gets BOTH wrong -> raw objective score = -1.5 - 1.5 = -3.0 -> floored at 0.00!
        Answer::create(['attempt_id' => $attempt->id, 'attempt_question_id' => $aq1->id, 'selected_option_id' => $v1WrongId, 'client_seq' => 1, 'saved_at' => now('UTC')]);
        Answer::create(['attempt_id' => $attempt->id, 'attempt_question_id' => $aq2->id, 'selected_option_id' => $v2WrongId, 'client_seq' => 1, 'saved_at' => now('UTC')]);

        // Edit source question q1 (v2 flips correct option to index 1) -> frozen attempt v1 MUST still mark WrongV1 wrong!
        $bank->updateQuestion($teacher, $q1, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Modified v2?',
            'marks' => 3,
            'options' => ['RightV1', 'WrongV1'],
            'correct_option' => 1,
        ]);

        $finalized = app(AttemptSubmissionService::class)->submit($attempt, 'manual');
        $this->assertEquals(0.00, (float) $finalized->result->objective_score);
        $this->assertEquals(0.00, (float) $finalized->result->total_score);
        $this->assertFalse($finalized->result->is_passed);

        // Fix q2 answer directly in test to 1 right (+3.0) + 1 wrong (-1.5) = 1.50 / 6.00 = 25.00% < 50%
        $v2RightId = $q2->currentVersion->options->firstWhere('option_text', 'Right2')->id;
        Answer::query()->where('attempt_question_id', $aq2->id)->update(['selected_option_id' => $v2RightId]);
        $recalc = app(ResultRecalculationService::class)->recalculateAttempt($finalized);

        $this->assertSame(1, ExamResult::query()->where('attempt_id', $attempt->id)->count());
        $this->assertEquals(1.50, (float) $recalc->objective_score);
        $this->assertEquals(25.00, (float) $recalc->percentage);
        $this->assertFalse($recalc->is_passed);

        // Make q1 unanswered (0) + q2 right (+3.0) = 3.00 / 6.00 = 50.00% -> exact threshold boundary PASS
        Answer::query()->where('attempt_question_id', $aq1->id)->delete();
        $boundary = app(ResultRecalculationService::class)->recalculateAttempt($finalized->fresh());
        $this->assertEquals(3.00, (float) $boundary->objective_score);
        $this->assertEquals(50.00, (float) $boundary->percentage);
        $this->assertTrue($boundary->is_passed);
    }
}

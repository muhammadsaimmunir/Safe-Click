<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\StudentGroup;
use App\Modules\Academic\Models\Topic;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use App\Modules\Examination\Models\ExamAssignment;
use App\Modules\Examination\Models\ExamQuestion;
use App\Modules\Examination\Services\ExamAssignmentService;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Services\QuestionBankService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ExamBuilderAndAssignmentTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_multi_step_builder_pool_rules_preview_publish_and_lifecycle(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $student1 = User::factory()->student()->create();
        $student2 = User::factory()->student()->create();

        $topic = Topic::factory()->create();
        $subject = $topic->domain->subject;

        $class = AcademicClass::factory()->create(['teacher_id' => $teacher->id]);
        $class->students()->attach([$student1->id, $student2->id]);

        $group = StudentGroup::factory()->create(['class_id' => $class->id, 'created_by' => $teacher->id]);
        $group->members()->attach([$student1->id]); // Overlaps with class membership

        $bank = app(QuestionBankService::class);
        $manualQ = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'body' => 'Explain Dijkstra relaxation invariant.',
            'marks' => 5,
            'rubric_text' => 'Mention shortest path upper bound.',
        ]);

        $poolQuestions = [];
        for ($i = 1; $i <= 3; $i++) {
            $poolQuestions[] = $bank->createQuestion($teacher, [
                'topic_id' => $topic->id,
                'type' => QuestionType::SingleMcq->value,
                'difficulty' => QuestionDifficulty::Easy->value,
                'body' => "Pool Easy MCQ {$i}?",
                'marks' => 2,
                'options' => ['True', 'False'],
                'correct_option' => 0,
            ]);
        }

        // Student blocked from exam builder; Teacher create form renders
        $this->actingAs($student1)->get('/teacher/exams')->assertStatus(403);
        $this->actingAs($teacher)->get('/teacher/exams/create')->assertStatus(200);

        // Step 1: Create Draft
        $createResp = $this->actingAs($teacher)->post('/teacher/exams', [
            'title' => 'Algorithms Midterm',
            'subject_id' => $subject->id,
            'description' => 'Covers shortest paths and graphs.',
            'instructions' => 'Fullscreen required. Read carefully.',
        ]);

        $exam = Exam::query()->firstOrFail();
        $createResp->assertRedirect("/teacher/exams/{$exam->id}/edit?step=2");
        $this->assertSame(ExamStatus::Draft, $exam->status);

        // All 7 builder pages, My Examinations index, Assign view, and Teacher Dashboard render cleanly
        $this->actingAs($teacher)->get('/teacher/exams')->assertStatus(200)->assertSee('Algorithms Midterm');
        for ($s = 1; $s <= 7; $s++) {
            $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/edit?step={$s}")->assertStatus(200);
        }
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/assign")->assertStatus(200);
        $this->actingAs($teacher)->get('/teacher/dashboard')->assertStatus(200)->assertSee('Algorithms Midterm');

        // Pool availability live JSON check
        $this->actingAs($teacher)->postJson('/teacher/exams/pool-check', [
            'topic_id' => $topic->id,
            'difficulty' => 'easy',
            'question_type' => 'single_mcq',
            'question_count' => 2,
        ])->assertStatus(200)->assertJson([
            'requested' => 2,
            'available' => 3,
            'sufficient' => true,
        ]);

        // Reject pool shortfall before mutating exam_questions
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 2,
            'selection_mode' => 'random',
            'selection_rules' => [[
                'topic_id' => $topic->id,
                'difficulty' => 'easy',
                'question_type' => 'single_mcq',
                'question_count' => 5,
            ]],
        ])->assertSessionHasErrors('exam');
        $this->assertSame(0, $exam->examQuestions()->count());

        // Step 2: Mixed manual (1 x 5 pts) + random rule (2 x 3 pts) = 3 questions, 11.00 marks
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 2,
            'next_step' => 3,
            'selection_mode' => 'mixed',
            'manual_question_ids' => [$manualQ->id],
            'manual_marks' => [$manualQ->id => '5.00'],
            'selection_rules' => [[
                'topic_id' => $topic->id,
                'difficulty' => 'easy',
                'question_type' => 'single_mcq',
                'question_count' => 2,
                'marks_per_question' => '3.00',
            ]],
        ])->assertRedirect("/teacher/exams/{$exam->id}/edit?step=3");

        $exam->refresh();
        $this->assertSame(3, $exam->examQuestions()->count());
        $this->assertSame(3, $exam->examQuestions()->distinct('question_version_id')->count('question_version_id'));
        $this->assertEquals(11.00, (float) $exam->total_marks);

        // Regenerate pool preserves question count & total marks
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/regenerate-pool")
            ->assertRedirect("/teacher/exams/{$exam->id}/edit?step=2");
        $this->assertSame(3, $exam->examQuestions()->count());
        $this->assertEquals(11.00, (float) $exam->fresh()->total_marks);

        // Step 3: Duration, pass threshold & negative marking
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 3,
            'next_step' => 4,
            'duration_minutes' => 45,
            'pass_threshold_percent' => 60,
            'negative_marking_enabled' => 1,
            'negative_marking_ratio' => 0.25,
        ])->assertRedirect("/teacher/exams/{$exam->id}/edit?step=4");

        // Step 4: Reject invalid schedule (duration 45 min > 20 min window)
        $start = now('UTC')->addHour();
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 4,
            'start_at' => $start->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->addMinutes(20)->format('Y-m-d\TH:i'),
            'attempt_limit' => 2,
            'release_mode' => ExamReleaseMode::Manual->value,
        ])->assertSessionHasErrors('duration_minutes');

        // Step 4: Valid schedule
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 4,
            'next_step' => 5,
            'start_at' => $start->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->addHours(2)->format('Y-m-d\TH:i'),
            'attempt_limit' => 2,
            'shuffle_questions' => 1,
            'shuffle_options' => 1,
            'release_mode' => ExamReleaseMode::Manual->value,
        ])->assertRedirect("/teacher/exams/{$exam->id}/edit?step=5");

        // Step 5: Secure Mode & interruption policy
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 5,
            'next_step' => 6,
            'secure_mode_enabled' => 1,
            'restrict_copy_paste' => 1,
            'restrict_context_menu' => 1,
            'timer_continues_during_interruption' => 1,
            'interruption_flag_threshold' => 4,
        ])->assertRedirect("/teacher/exams/{$exam->id}/edit?step=6");

        // Step 6: Overlapping assignments (class + group + direct student1) deduplicate cleanly
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/assign", [
            'class_ids' => [$class->id],
            'group_ids' => [$group->id],
            'student_ids' => [$student1->id],
            'mode' => 'sync',
            'return_to_builder' => 1,
            'next_step' => 7,
        ])->assertRedirect("/teacher/exams/{$exam->id}/edit?step=7");

        // Re-posting overlapping append must not create duplicate rows
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/assign", [
            'class_ids' => [$class->id],
            'student_ids' => [$student1->id],
        ])->assertRedirect("/teacher/exams/{$exam->id}/assign");

        $this->assertSame(3, ExamAssignment::query()->where('exam_id', $exam->id)->count());
        $resolvedStudents = app(ExamAssignmentService::class)->resolveEligibleStudents($exam);
        $this->assertCount(2, $resolvedStudents);

        // Teacher Preview works & creates zero student attempts
        $this->actingAs($teacher)->get("/teacher/exams/{$exam->id}/preview?shuffled=1")
            ->assertStatus(200)
            ->assertSee('Teacher Preview Mode')
            ->assertSee('11.00 Total Marks');
        $this->assertSame(0, Schema::hasTable('attempts') ? DB::table('attempts')->count() : 0);

        // Another teacher cannot preview, edit, assign, or publish
        $this->actingAs($otherTeacher)->get("/teacher/exams/{$exam->id}/preview")->assertStatus(403);
        $this->actingAs($otherTeacher)->put("/teacher/exams/{$exam->id}", ['step' => 1, 'title' => 'Hijack'])->assertStatus(403);
        $this->actingAs($otherTeacher)->post("/teacher/exams/{$exam->id}/publish")->assertStatus(403);

        // Step 7: Publish exam
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/publish")
            ->assertRedirect('/teacher/exams');

        $exam->refresh();
        $this->assertSame(ExamStatus::Published, $exam->status);
        $this->assertNotNull($exam->published_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'exam_published', 'entity_id' => $exam->id]);

        // Published exam modifications blocked (cannot change title, duration, or pool)
        $pinnedSnapshot = ExamQuestion::query()->where('exam_id', $exam->id)->pluck('question_version_id')->all();
        $this->actingAs($teacher)->put("/teacher/exams/{$exam->id}", [
            'step' => 1,
            'title' => 'Mutated After Publish',
        ])->assertSessionHasErrors('exam');
        $this->assertSame('Algorithms Midterm', $exam->fresh()->title);

        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/regenerate-pool")
            ->assertSessionHasErrors('questions');
        $this->assertSame($pinnedSnapshot, ExamQuestion::query()->where('exam_id', $exam->id)->pluck('question_version_id')->all());

        // Editing source question creates v2 while published exam retains v1 snapshot
        $originalVersionId = $manualQ->current_version_id;
        $bank->updateQuestion($teacher, $manualQ, [
            'topic_id' => $topic->id,
            'type' => QuestionType::ShortAnswer->value,
            'difficulty' => QuestionDifficulty::Hard->value,
            'body' => 'Modified question text v2',
            'marks' => 9,
        ]);
        $this->assertContains($originalVersionId, ExamQuestion::query()->where('exam_id', $exam->id)->pluck('question_version_id')->all());

        // Assigning new individual student to published exam works cleanly
        $extraStudent = User::factory()->student()->create();
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/assign", [
            'student_ids' => [$extraStudent->id],
        ])->assertRedirect("/teacher/exams/{$exam->id}/assign");
        $this->assertCount(3, app(ExamAssignmentService::class)->resolveEligibleStudents($exam));

        // Cannot archive while published; must close first
        $this->actingAs($teacher)->patch("/teacher/exams/{$exam->id}/archive")->assertStatus(403);

        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/close")->assertRedirect('/teacher/exams');
        $this->assertSame(ExamStatus::Closed, $exam->fresh()->status);

        // Closed exam rejects new assignments
        $anotherStudent = User::factory()->student()->create();
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/assign", [
            'student_ids' => [$anotherStudent->id],
        ])->assertStatus(403);

        // Archive closed exam
        $this->actingAs($teacher)->patch("/teacher/exams/{$exam->id}/archive")->assertRedirect('/teacher/exams');
        $this->assertSame(ExamStatus::Archived, $exam->fresh()->status);

        // Admin exams oversight displays Phase 7 exam cleanly
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/exams')->assertStatus(200)->assertSee('Algorithms Midterm');
    }

    public function test_teacher_cannot_assign_another_teachers_class_or_publish_empty_or_expired_exam(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $otherClass = AcademicClass::factory()->create(['teacher_id' => $otherTeacher->id]);
        $topic = Topic::factory()->create();

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'status' => ExamStatus::Draft,
        ]);

        // Empty draft cannot publish
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/publish")
            ->assertSessionHasErrors('publish');

        // Cannot assign another teacher's class
        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/assign", [
            'class_ids' => [$otherClass->id],
        ])->assertStatus(403);

        // Expired window cannot publish even with a question
        $q = app(QuestionBankService::class)->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Sample Q?',
            'marks' => 1,
            'options' => ['Yes', 'No'],
            'correct_option' => 0,
        ]);

        ExamQuestion::create([
            'exam_id' => $exam->id,
            'question_version_id' => $q->current_version_id,
            'marks' => 1.00,
            'order_no' => 1,
        ]);

        $exam->update([
            'start_at' => now('UTC')->subHours(3),
            'end_at' => now('UTC')->subHour(),
        ]);

        $this->actingAs($teacher)->post("/teacher/exams/{$exam->id}/publish")
            ->assertSessionHasErrors('publish');
        $this->assertSame(ExamStatus::Draft, $exam->fresh()->status);
    }
}

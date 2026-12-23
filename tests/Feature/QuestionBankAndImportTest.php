<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use App\Modules\Examination\Models\Exam;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\QuestionBank\Models\QuestionVersion;
use App\Modules\Transfer\Models\QuestionImport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class QuestionBankAndImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_crud_filtering_and_immutable_question_versioning(): void
    {
        $teacher = User::factory()->teacher()->create();
        $otherTeacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();
        $topic = Topic::factory()->create();

        // Student blocked
        $this->actingAs($student)->get('/teacher/questions')->assertStatus(403);

        // Create MCQ & Descriptive questions
        $this->actingAs($teacher)->post('/teacher/questions', [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => 'medium',
            'body' => 'Original MCQ stem?',
            'marks' => 2,
            'tags' => 'trees,midterm',
            'source_attribution' => 'Teacher-authored',
            'explanation' => 'Original explanation.',
            'options' => ['Alpha', 'Beta', 'Gamma'],
            'correct_option' => 1,
        ])->assertRedirect('/teacher/questions');

        $this->actingAs($teacher)->post('/teacher/questions', [
            'topic_id' => $topic->id,
            'type' => QuestionType::LongAnswer->value,
            'difficulty' => 'hard',
            'body' => 'Explain B+ Tree leaf linkage.',
            'marks' => 10,
            'rubric_text' => '5 pts fanout, 5 pts sequential scan',
        ])->assertRedirect('/teacher/questions');

        $mcq = Question::query()->firstOrFail();
        $v1Id = $mcq->current_version_id;

        // Pin v1 into an exam
        $exam = Exam::create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Pinned Snapshot Exam',
            'duration_seconds' => 1800,
            'start_at' => now(),
            'end_at' => now()->addDay(),
        ]);

        DB::table('exam_questions')->insert([
            'exam_id' => $exam->id,
            'question_version_id' => $v1Id,
            'marks' => 2.00,
            'order_no' => 1,
        ]);

        // Another teacher cannot edit or archive
        $this->actingAs($otherTeacher)->get("/teacher/questions/{$mcq->id}/edit")->assertStatus(403);
        $this->actingAs($otherTeacher)->patch("/teacher/questions/{$mcq->id}/archive")->assertStatus(403);

        // Owning teacher edits -> creates v2 while v1 stays immutable for exam_questions
        $this->actingAs($teacher)->put("/teacher/questions/{$mcq->id}", [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => 'hard',
            'body' => 'Updated MCQ stem v2?',
            'marks' => 5,
            'options' => ['Alpha', 'Updated Beta'],
            'correct_option' => 0,
        ])->assertRedirect('/teacher/questions');

        $mcq->refresh();
        $this->assertNotSame($v1Id, $mcq->current_version_id);
        $this->assertSame(2, $mcq->currentVersion->version_no);
        $this->assertSame('Original MCQ stem?', QuestionVersion::findOrFail($v1Id)->body);
        $this->assertDatabaseHas('exam_questions', ['exam_id' => $exam->id, 'question_version_id' => $v1Id]);

        // Filter & search
        $this->actingAs($teacher)
            ->get('/teacher/questions?search=Updated+MCQ&difficulty=hard')
            ->assertStatus(200)
            ->assertSee('Updated MCQ stem v2?');

        // Archive toggle
        $this->actingAs($teacher)->patch("/teacher/questions/{$mcq->id}/archive")->assertRedirect('/teacher/questions');
        $this->assertSame('archived', $mcq->fresh()->status);
    }

    public function test_csv_import_validation_preview_duplicate_detection_and_atomic_commit(): void
    {
        $teacher = User::factory()->teacher()->create();

        // Template download
        $tpl = $this->actingAs($teacher)->get('/teacher/questions/template.csv');
        $tpl->assertStatus(200);
        $this->assertStringContainsString('question_text,option_a,option_b', $tpl->streamedContent());

        // Reject invalid file extension (.php)
        $phpFile = UploadedFile::fake()->createWithContent('shell.php', '<?php echo 1; ?>');
        $this->actingAs($teacher)->post('/teacher/questions/import', ['file' => $phpFile])
            ->assertSessionHasErrors('file');

        // Mixed CSV: 2 valid (1 classic 12-col MCQ, 1 short_answer) + 3 invalid (missing correct_option, bad marks, duplicate)
        $csvContent = implode("\n", [
            'subject,domain,topic,difficulty,question_text,option_a,option_b,option_c,option_d,correct_option,marks,explanation,question_type,rubric_text,tags,source',
            'Computer Science,Programming,PHP Basics,Medium,"Which symbol starts a PHP variable?",$,#,@,&,A,1,"Dollar sign",single_mcq,,"php,syntax",Teacher-authored',
            'Computer Science,Programming,PHP Basics,Easy,"Define CSRF token.",,,,,,5,"Prevents forged requests",short_answer,"Mentions per-session secret",security,Teacher-authored',
            'Computer Science,Programming,PHP Basics,Medium,"Missing key question?",Yes,No,,,,1,"No key",single_mcq,,,',
            'Computer Science,Programming,PHP Basics,Easy,"Negative marks question?",Yes,No,,,A,-2,"Bad marks",single_mcq,,,',
            'Computer Science,Programming,PHP Basics,Medium,"Which symbol starts a PHP variable?",$,#,@,&,A,1,"Duplicate in file",single_mcq,,,',
        ]);

        $upload = UploadedFile::fake()->createWithContent('mixed_questions.csv', $csvContent);

        $previewRes = $this->actingAs($teacher)->post('/teacher/questions/import', ['file' => $upload]);
        $previewRes->assertRedirect();

        // Nothing committed before user confirmation!
        $this->assertSame(0, Question::query()->count());

        $importRecord = QuestionImport::query()->firstOrFail();
        $this->assertSame('previewed', $importRecord->status);
        $this->assertSame(5, $importRecord->total_rows);
        $this->assertSame(3, $importRecord->failed_rows);
        $this->assertCount(2, $importRecord->preview_payload_json);

        // Stored outside public/
        $this->assertFalse(file_exists(public_path($importRecord->stored_path)));

        // View preview page
        $this->actingAs($teacher)
            ->get('/teacher/questions/import?preview='.$importRecord->preview_token)
            ->assertStatus(200)
            ->assertSee('2 Valid Rows')
            ->assertSee('3 Row Errors');

        // Commit approved import
        $this->actingAs($teacher)->post('/teacher/questions/import/commit', [
            'preview_token' => $importRecord->preview_token,
        ])->assertRedirect();

        $this->assertSame(2, Question::query()->count());
        $this->assertSame('committed', $importRecord->fresh()->status);
        $this->assertSame(2, $importRecord->fresh()->imported_rows);

        // Double-submit same preview token does not duplicate questions
        $this->actingAs($teacher)->post('/teacher/questions/import/commit', [
            'preview_token' => $importRecord->preview_token,
        ])->assertRedirect();
        $this->assertSame(2, Question::query()->count());

        // Re-uploading exact same valid question detects existing DB duplicate
        $reupload = UploadedFile::fake()->createWithContent('reupload.csv', implode("\n", [
            'subject,domain,topic,difficulty,question_text,option_a,option_b,option_c,option_d,correct_option,marks,explanation',
            'Computer Science,Programming,PHP Basics,Medium,"Which symbol starts a PHP variable?",$,#,@,&,A,1,"Dollar sign"',
        ]));
        $this->actingAs($teacher)->post('/teacher/questions/import', ['file' => $reupload])->assertRedirect();
        $latestImport = QuestionImport::query()->latest('id')->firstOrFail();
        $this->assertSame(1, $latestImport->failed_rows);
        $this->assertCount(0, $latestImport->preview_payload_json);
    }
}

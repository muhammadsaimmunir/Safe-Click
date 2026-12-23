<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Academic\Models\AcademicClass;
use App\Modules\Academic\Models\Topic;
use App\Modules\AttemptEngine\Models\AttemptQuestion;
use App\Modules\AttemptEngine\Services\AttemptInitializationService;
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
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class Phase13SecurityAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_including_csp_and_https_hsts_are_enforced(): void
    {
        $httpResp = $this->get('/');
        $httpResp->assertStatus(200)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
            ->assertHeader('Content-Security-Policy');
        $this->assertStringContainsString("object-src 'none'", (string) $httpResp->headers->get('Content-Security-Policy'));
        $this->assertNull($httpResp->headers->get('Strict-Transport-Security'));

        $httpsResp = $this->get('https://localhost/');
        $httpsResp->assertStatus(200)
            ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
    }

    public function test_private_local_storage_disk_does_not_expose_automatic_file_serving(): void
    {
        $this->assertFalse((bool) Config::get('filesystems.disks.local.serve'));
    }

    public function test_authenticated_users_receive_exact_role_dashboard_link_on_public_and_error_pages(): void
    {
        $admin = User::factory()->admin()->create();
        $teacher = User::factory()->teacher()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)->get('/')->assertStatus(200)->assertSee('/admin/dashboard', false);
        $this->actingAs($admin)->get('/nonexistent-route-phase13')->assertStatus(404)->assertSee('/admin/dashboard', false);

        $this->actingAs($teacher)->get('/')->assertStatus(200)->assertSee('/teacher/dashboard', false);
        $this->actingAs($teacher)->get('/admin/dashboard')->assertStatus(403)->assertSee('/teacher/dashboard', false);

        $this->actingAs($student)->get('/admin/dashboard')->assertStatus(403)->assertSee('/student/dashboard', false);
    }

    public function test_question_bank_search_neutralizes_sqli_and_xss_payloads(): void
    {
        $teacher = User::factory()->teacher()->create();
        $sqliPayload = "' OR 1=1 --";
        $xssPayload = '<script>alert(1)</script>';

        $this->actingAs($teacher)
            ->get('/teacher/questions?search='.urlencode($sqliPayload))
            ->assertStatus(200);

        $this->actingAs($teacher)
            ->get('/teacher/questions?search='.urlencode($xssPayload))
            ->assertStatus(200)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_profile_update_rejects_mass_assignment_role_escalation_and_user_serialization_hides_secrets(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs($student)
            ->put('/profile', [
                'name' => 'Updated Student',
                'role' => UserRole::Admin->value,
                'status' => 'active',
            ])
            ->assertRedirect();

        $student->refresh();
        $this->assertSame('Updated Student', $student->name);
        $this->assertSame(UserRole::Student, $student->role);

        $serialized = $student->toArray();
        $this->assertArrayNotHasKey('password', $serialized);
        $this->assertArrayNotHasKey('remember_token', $serialized);
    }

    public function test_unsafe_question_import_uploads_are_rejected(): void
    {
        $teacher = User::factory()->teacher()->create();

        $phpUpload = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($teacher)
            ->post('/teacher/questions/import', ['file' => $phpUpload])
            ->assertSessionHasErrors('file');

        $emptyCsv = UploadedFile::fake()->create('empty.csv', 0, 'text/csv');
        $this->actingAs($teacher)
            ->post('/teacher/questions/import', ['file' => $emptyCsv])
            ->assertSessionHasErrors('file');
    }

    public function test_exam_room_rejects_cross_question_options_stale_revisions_and_strips_answer_keys(): void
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
            'body' => 'Q1 Integrity Prompt',
            'marks' => 2,
            'options' => ['Opt A', 'Opt B'],
            'correct_option' => 0,
            'explanation' => 'SECRET_EXPLANATION_Q1',
        ]);
        $q2 = $bank->createQuestion($teacher, [
            'topic_id' => $topic->id,
            'type' => QuestionType::SingleMcq->value,
            'difficulty' => QuestionDifficulty::Easy->value,
            'body' => 'Q2 Integrity Prompt',
            'marks' => 2,
            'options' => ['Foreign X', 'Foreign Y'],
            'correct_option' => 1,
        ]);

        $exam = Exam::factory()->create([
            'created_by' => $teacher->id,
            'subject_id' => $topic->domain->subject_id,
            'title' => 'Integrity Verification Exam',
            'duration_seconds' => 1800,
            'start_at' => now('UTC')->subMinutes(5),
            'end_at' => now('UTC')->addHour(),
            'total_marks' => 4,
            'shuffle_questions' => false,
            'shuffle_options' => false,
            'release_mode' => ExamReleaseMode::Manual,
            'status' => ExamStatus::Published,
        ]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q1->current_version_id, 'marks' => 2, 'order_no' => 1]);
        ExamQuestion::create(['exam_id' => $exam->id, 'question_version_id' => $q2->current_version_id, 'marks' => 2, 'order_no' => 2]);
        app(ExamAssignmentService::class)->assignTargets($teacher, $exam, [$class->id], [], [], true);

        $attempt = app(AttemptInitializationService::class)->startOrResume($student, $exam, '127.0.0.1');

        // Student JSON payload strictly omits answer keys & explanations
        $jsonResp = $this->actingAs($student)->getJson("/attempts/{$attempt->id}/questions");
        $jsonResp->assertStatus(200)
            ->assertDontSee('is_correct', false)
            ->assertDontSee('SECRET_EXPLANATION_Q1', false)
            ->assertDontSee('rubric_text', false);

        $aq1 = AttemptQuestion::query()->where('attempt_id', $attempt->id)->where('order_no', 1)->firstOrFail();
        $foreignOptId = $q2->currentVersion->options->first()->id;
        $validOptA = $q1->currentVersion->options->firstWhere('option_text', 'Opt A')->id;
        $validOptB = $q1->currentVersion->options->firstWhere('option_text', 'Opt B')->id;

        // Cross-question option injection rejected
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq1->id,
            'selected_option_id' => $foreignOptId,
            'client_seq' => 1,
        ])->assertStatus(422);

        // Newer seq 2 succeeds; stale seq 1 must not overwrite
        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq1->id,
            'selected_option_id' => $validOptA,
            'client_seq' => 2,
        ])->assertStatus(200)->assertJson(['saved' => true, 'stale_ignored' => false]);

        $this->actingAs($student)->postJson("/attempts/{$attempt->id}/answers", [
            'attempt_question_id' => $aq1->id,
            'selected_option_id' => $validOptB,
            'client_seq' => 1,
        ])->assertStatus(200)->assertJson(['saved' => false, 'stale_ignored' => true]);

        $this->assertDatabaseHas('answers', [
            'attempt_question_id' => $aq1->id,
            'selected_option_id' => $validOptA,
            'client_seq' => 2,
        ]);
    }
}

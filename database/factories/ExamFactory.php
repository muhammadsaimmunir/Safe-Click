<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Academic\Models\Subject;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamSelectionMode;
use App\Modules\Examination\Domain\ExamStatus;
use App\Modules\Examination\Models\Exam;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Exam>
 */
class ExamFactory extends Factory
{
    protected $model = Exam::class;

    public function definition(): array
    {
        return [
            'created_by' => User::factory()->teacher(),
            'subject_id' => Subject::factory(),
            'title' => $this->faker->sentence(4),
            'description' => $this->faker->sentence(10),
            'instructions' => 'Read each question carefully. Ensure a stable connection before starting.',
            'duration_seconds' => 3600,
            'start_at' => now('UTC')->subMinutes(10),
            'end_at' => now('UTC')->addHours(4),
            'attempt_limit' => 1,
            'pass_threshold_percent' => 50.00,
            'total_marks' => 0.00,
            'negative_marking_ratio' => 0.0000,
            'shuffle_questions' => true,
            'shuffle_options' => true,
            'secure_mode_enabled' => true,
            'release_mode' => ExamReleaseMode::Manual,
            'selection_mode' => ExamSelectionMode::Manual,
            'settings_json' => [
                'restrict_copy_paste' => true,
                'restrict_context_menu' => true,
                'interruption_countdown_seconds' => 10,
                'timer_continues_during_interruption' => true,
                'interruption_flag_threshold' => 3,
                'show_answer_review_on_release' => false,
            ],
            'status' => ExamStatus::Draft,
        ];
    }
}

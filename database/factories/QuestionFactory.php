<?php

namespace Database\Factories;

use App\Models\User;
use App\Modules\Academic\Models\Topic;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use App\Modules\QuestionBank\Models\Question;
use App\Modules\QuestionBank\Models\QuestionOption;
use App\Modules\QuestionBank\Models\QuestionVersion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Question>
 */
class QuestionFactory extends Factory
{
    protected $model = Question::class;

    public function definition(): array
    {
        return [
            'created_by' => User::factory()->teacher(),
            'topic_id' => Topic::factory(),
            'status' => 'active',
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (Question $question): void {
            if ($question->current_version_id !== null) {
                return;
            }

            $body = fake()->sentence(10).'?';
            $version = QuestionVersion::create([
                'question_id' => $question->id,
                'version_no' => 1,
                'type' => QuestionType::SingleMcq,
                'difficulty' => QuestionDifficulty::Medium,
                'body' => $body,
                'marks' => 2.00,
                'explanation' => fake()->sentence(),
                'tags_json' => ['sample'],
                'source_attribution' => 'Teacher-authored',
                'content_hash' => hash('sha256', 'single_mcq|'.strtolower(trim($body))),
                'created_at' => now(),
            ]);

            foreach (['Option A', 'Option B', 'Option C', 'Option D'] as $idx => $label) {
                QuestionOption::create([
                    'question_version_id' => $version->id,
                    'option_text' => $label,
                    'is_correct' => $idx === 0,
                    'display_order' => $idx + 1,
                ]);
            }

            $question->forceFill(['current_version_id' => $version->id])->save();
        });
    }
}

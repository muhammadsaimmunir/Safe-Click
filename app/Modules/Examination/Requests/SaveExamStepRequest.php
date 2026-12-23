<?php

namespace App\Modules\Examination\Requests;

use App\Modules\Auth\Domain\UserRole;
use App\Modules\Examination\Domain\ExamReleaseMode;
use App\Modules\Examination\Domain\ExamSelectionMode;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates both initial draft creation and individual resumable Exam Builder wizard steps (1–6).
 */
class SaveExamStepRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        if ($this->has('manual_question_ids') && ! $this->has('manual_questions')) {
            $marksMap = (array) $this->input('manual_marks', []);
            $items = [];

            foreach ((array) $this->input('manual_question_ids', []) as $qId) {
                $id = (int) $qId;
                if ($id <= 0) {
                    continue;
                }
                $rawMark = $marksMap[$id] ?? $marksMap[(string) $id] ?? null;
                $items[] = [
                    'question_id' => $id,
                    'marks' => ($rawMark !== null && $rawMark !== '') ? $rawMark : null,
                ];
            }

            $merge['manual_questions'] = $items;
        }

        if ($this->has('selection_rules')) {
            $filteredRules = [];
            foreach ((array) $this->input('selection_rules', []) as $rule) {
                if (! is_array($rule)) {
                    continue;
                }
                $hasAny = filled($rule['question_count'] ?? null)
                    || filled($rule['topic_id'] ?? null)
                    || filled($rule['domain_id'] ?? null)
                    || filled($rule['subject_id'] ?? null)
                    || filled($rule['difficulty'] ?? null)
                    || filled($rule['question_type'] ?? null);

                if ($hasAny) {
                    $filteredRules[] = $rule;
                }
            }
            $merge['selection_rules'] = $filteredRules;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    public function rules(): array
    {
        $step = (int) $this->input('step', 1);
        $isCreate = $this->isMethod('POST');

        return [
            'step' => ['nullable', 'integer', 'min:1', 'max:7'],
            'next_step' => ['nullable', 'integer', 'min:1', 'max:7'],
            'window_timezone' => ['nullable', 'timezone'],

            // Step 1: Basic Information
            'title' => [Rule::requiredIf($isCreate || $step === 1), 'string', 'min:3', 'max:180'],
            'subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'description' => ['nullable', 'string', 'max:2000'],
            'instructions' => ['nullable', 'string', 'max:5000'],

            // Step 2: Question Selection & Pool Rules
            'selection_mode' => ['nullable', Rule::enum(ExamSelectionMode::class)],
            'manual_questions' => ['nullable', 'array'],
            'manual_questions.*.question_id' => ['required', 'integer', 'exists:questions,id'],
            'manual_questions.*.marks' => ['nullable', 'numeric', 'min:0.25', 'max:500'],
            'selection_rules' => ['nullable', 'array'],
            'selection_rules.*.subject_id' => ['nullable', 'integer', 'exists:subjects,id'],
            'selection_rules.*.domain_id' => ['nullable', 'integer', 'exists:domains,id'],
            'selection_rules.*.topic_id' => ['nullable', 'integer', 'exists:topics,id'],
            'selection_rules.*.difficulty' => ['nullable', Rule::enum(QuestionDifficulty::class)],
            'selection_rules.*.question_type' => ['nullable', Rule::enum(QuestionType::class)],
            'selection_rules.*.question_count' => ['required', 'integer', 'min:1', 'max:200'],
            'selection_rules.*.marks_per_question' => ['nullable', 'numeric', 'min:0.25', 'max:500'],

            // Step 3: Duration, Marks, Pass Threshold & Negative Marking
            'duration_minutes' => [Rule::requiredIf($step === 3), 'integer', 'min:1', 'max:600'],
            'pass_threshold_percent' => [Rule::requiredIf($step === 3), 'numeric', 'min:0', 'max:100'],
            'negative_marking_enabled' => ['nullable', 'boolean'],
            'negative_marking_ratio' => ['nullable', 'numeric', 'min:0', 'max:1'],

            // Step 4: Scheduling, Attempt Limits & Randomization
            'start_at' => [Rule::requiredIf($step === 4), 'date'],
            'end_at' => [Rule::requiredIf($step === 4), 'date', 'after:start_at'],
            'attempt_limit' => [Rule::requiredIf($step === 4), 'integer', 'min:1', 'max:20'],
            'shuffle_questions' => ['nullable', 'boolean'],
            'shuffle_options' => ['nullable', 'boolean'],
            'release_mode' => [Rule::requiredIf($step === 4), Rule::enum(ExamReleaseMode::class)],

            // Step 5: Secure Mode & Interruption Policy
            'secure_mode_enabled' => ['nullable', 'boolean'],
            'restrict_copy_paste' => ['nullable', 'boolean'],
            'restrict_context_menu' => ['nullable', 'boolean'],
            'timer_continues_during_interruption' => ['nullable', 'boolean'],
            'interruption_flag_threshold' => [Rule::requiredIf($step === 5), 'integer', 'min:1', 'max:50'],
            'show_answer_review_on_release' => ['nullable', 'boolean'],

            // Step 6: Assignments
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:student_groups,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}

<?php

namespace App\Modules\QuestionBank\Requests;

use App\Modules\Auth\Domain\UserRole;
use App\Modules\QuestionBank\Domain\QuestionDifficulty;
use App\Modules\QuestionBank\Domain\QuestionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveQuestionRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function rules(): array
    {
        return [
            'topic_id' => ['required', 'integer', 'exists:topics,id'],
            'type' => ['required', Rule::enum(QuestionType::class)],
            'difficulty' => ['required', Rule::enum(QuestionDifficulty::class)],
            'body' => ['required', 'string', 'min:3', 'max:10000'],
            'marks' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'rubric_text' => ['nullable', 'string', 'max:5000'],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'tags' => ['nullable', 'string', 'max:500'],
            'source_attribution' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:active,archived'],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*' => ['nullable', 'string', 'max:1000'],
            'correct_option' => ['nullable'],
            'correct_options' => ['nullable', 'array'],
            'correct_options.*' => ['integer', 'min:0', 'max:5'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v): void {
            $type = QuestionType::tryFrom((string) $this->input('type'));
            if ($type === null || ! $type->isObjective()) {
                return;
            }

            $options = array_values(array_filter(
                array_map(fn ($o) => trim((string) $o), (array) $this->input('options', [])),
                fn ($o) => $o !== ''
            ));

            if (count($options) < 2) {
                $v->errors()->add('options', 'MCQ questions require at least 2 non-empty options.');

                return;
            }

            if ($type === QuestionType::SingleMcq) {
                $selected = $this->input('correct_option');
                if ($selected === null || $selected === '' || ! isset($this->input('options')[(int) $selected]) || trim((string) $this->input('options')[(int) $selected]) === '') {
                    $v->errors()->add('correct_option', 'Select exactly one valid correct option.');
                }
            }

            if ($type === QuestionType::MultiMcq) {
                $selectedIndices = array_filter((array) $this->input('correct_options', []), fn ($idx) => trim((string) ($this->input('options')[(int) $idx] ?? '')) !== '');
                if (count($selectedIndices) < 1) {
                    $v->errors()->add('correct_options', 'Select at least one valid correct option for multi-select MCQ.');
                }
            }
        });
    }
}

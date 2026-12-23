<?php

namespace App\Modules\AttemptEngine\Requests;

use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates incoming Exam Room answer autosave payloads (FR-10, BR-05).
 */
class SaveAutosaveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->isActive() && $user->hasRole(UserRole::Student);
    }

    public function rules(): array
    {
        return [
            'attempt_question_id' => ['required', 'integer', 'min:1'],
            'selected_option_id' => ['nullable', 'integer', 'min:1'],
            'selected_option_ids' => ['nullable', 'array'],
            'selected_option_ids.*' => ['integer', 'min:1'],
            'answer_text' => ['nullable', 'string', 'max:50000'],
            'is_marked_for_review' => ['nullable', 'boolean'],
            'client_seq' => ['required', 'integer', 'min:1'],
        ];
    }
}

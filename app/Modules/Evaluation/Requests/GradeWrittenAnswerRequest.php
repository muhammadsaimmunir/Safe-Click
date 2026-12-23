<?php

namespace App\Modules\Evaluation\Requests;

use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates instructor marks and feedback submissions for written responses (FR-16).
 */
class GradeWrittenAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->isActive()
            && ($user->hasRole(UserRole::Teacher) || $user->hasRole(UserRole::Admin));
    }

    public function rules(): array
    {
        return [
            'marks' => ['required', 'numeric', 'min:0', 'max:500'],
            'feedback_text' => ['nullable', 'string', 'max:5000'],
            'next_item_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}

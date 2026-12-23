<?php

namespace App\Modules\Examination\Requests;

use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates examination target assignment updates across classes, student groups, and individual students (FR-08).
 */
class AssignExamRequest extends FormRequest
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
            'mode' => ['nullable', 'in:sync,append'],
            'class_ids' => ['nullable', 'array'],
            'class_ids.*' => ['integer', 'exists:classes,id'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:student_groups,id'],
            'student_ids' => ['nullable', 'array'],
            'student_ids.*' => ['integer', 'exists:users,id'],
        ];
    }
}

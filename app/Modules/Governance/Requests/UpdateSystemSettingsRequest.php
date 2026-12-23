<?php

namespace App\Modules\Governance\Requests;

use App\Modules\Auth\Domain\UserRole;
use Illuminate\Foundation\Http\FormRequest;

class UpdateSystemSettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole(UserRole::Admin) ?? false;
    }

    public function rules(): array
    {
        return [
            'institution_name' => ['required', 'string', 'min:2', 'max:160'],
            'display_timezone' => ['required', 'timezone'],
            'academic_term' => ['required', 'string', 'max:80'],
            'default_pass_threshold_percent' => ['required', 'integer', 'min:0', 'max:100'],
            'default_attempt_limit' => ['required', 'integer', 'min:1', 'max:20'],
            'default_negative_marking_enabled' => ['nullable', 'boolean'],
            'default_release_mode' => ['required', 'in:manual,immediate_objective'],
            'secure_mode_default' => ['nullable', 'boolean'],
            'interruption_flag_threshold' => ['required', 'integer', 'min:1', 'max:50'],
            'activity_log_retention_days' => ['required', 'integer', 'min:30', 'max:3650'],
            'audit_log_retention_days' => ['required', 'integer', 'min:90', 'max:3650'],
        ];
    }
}
